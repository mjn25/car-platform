<?php

namespace Tests\Concurrency\Support;

use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * PHP's built-in server started with several workers (PHP_CLI_SERVER_WORKERS),
 * so that the requests of a concurrency test really run in parallel processes
 * against the same database — the only way to exercise row locks for real.
 * The server inherits the environment of the test process (APP_KEY, DB_*),
 * with the session moved to the database so that all workers share it. Its
 * stdout/stderr (access lines, PHP errors) go to a temp file that logPath()
 * names, for the failure reports of the tests; stop() deletes it again.
 */
final class BuiltInServer
{
    /** @var resource|null */
    private $process;

    private string $log;

    private function __construct(private readonly string $baseUrl, private readonly int $port) {}

    public static function start(string $mediaRoot): self
    {
        if (PHP_OS_FAMILY === 'Windows') {
            throw new RuntimeException('the concurrency tests need PHP\'s built-in server with workers (not Windows)');
        }

        // a free port: bind, read it, release
        $probe = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($probe === false) {
            throw new RuntimeException("no free local port: {$errstr}");
        }
        $address = (string) stream_socket_get_name($probe, false);
        fclose($probe);
        $port = (int) substr($address, strrpos($address, ':') + 1);

        $log = (string) tempnam(sys_get_temp_dir(), 'car-platform-concurrency-');
        $root = dirname(__DIR__, 3);
        $command = sprintf(
            '%s -S 127.0.0.1:%d -t %s %s',
            escapeshellarg(PHP_BINARY),
            $port,
            escapeshellarg($root.'/public'),
            escapeshellarg($root.'/tests/Concurrency/server.php'),
        );

        $process = proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['file', $log, 'w'], 2 => ['file', $log, 'w']],
            $pipes,
            $root,
            array_merge(getenv(), [
                'APP_ENV' => 'testing',
                'PHP_CLI_SERVER_WORKERS' => '8',
                'SESSION_DRIVER' => 'database',
                'CONCURRENCY_MEDIA_ROOT' => $mediaRoot,
            ]),
        );
        if (! is_resource($process)) {
            throw new RuntimeException('could not start the built-in server');
        }

        $server = new self("http://127.0.0.1:{$port}", $port);
        $server->process = $process;
        $server->log = $log;

        // wait until it answers /up
        $deadline = microtime(true) + 20;
        do {
            $status = $server->probe();
            if ($status > 0) {
                return $server;
            }
            $running = proc_get_status($process);
            if (! $running['running']) {
                throw new RuntimeException("built-in server exited early:\n".(string) file_get_contents($log));
            }
            usleep(100_000);
        } while (microtime(true) < $deadline);

        $server->stop();

        throw new RuntimeException('built-in server did not answer within 20 s');
    }

    public function url(string $uri): string
    {
        return $this->baseUrl.$uri;
    }

    /** The file the server's stdout/stderr (access lines, PHP errors) go to. */
    public function logPath(): string
    {
        return $this->log;
    }

    public function stop(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            $deadline = microtime(true) + 5;
            do {
                $running = proc_get_status($this->process);
                if (! $running['running']) {
                    break;
                }
                usleep(20_000);
            } while (microtime(true) < $deadline);

            if ($running['running']) {
                proc_terminate($this->process, 9);
            }
            proc_close($this->process);
            $this->process = null;

            // php -S forks PHP_CLI_SERVER_WORKERS children that do NOT die
            // with the master (proc_terminate signals the master only). The
            // survivors keep holding the port and the database — find the
            // ones of THIS server by its port in their command line and end
            // them, instead of leaving orphans behind the test process.
            self::killSurvivors("127.0.0.1:{$this->port}");
        }

        File::delete($this->log);
    }

    /** @return list<int> pids whose command line is the built-in server of $address */
    private static function survivorsOf(string $address): array
    {
        $pids = [];
        foreach (glob('/proc/[0-9]*/cmdline') ?: [] as $file) {
            $cmdline = (string) @file_get_contents($file); // NUL separated
            if ($cmdline === '' || ! str_contains($cmdline, 'server.php') || ! str_contains($cmdline, $address)) {
                continue;
            }
            $pid = (int) basename(dirname($file));
            if ($pid > 1 && $pid !== getmypid()) {
                $pids[] = $pid;
            }
        }

        return $pids;
    }

    private static function killSurvivors(string $address): void
    {
        if (! function_exists('posix_kill')) {
            return;
        }

        $deadline = microtime(true) + 5;
        do {
            $survivors = self::survivorsOf($address);
            if ($survivors === []) {
                return;
            }
            foreach ($survivors as $pid) {
                @posix_kill($pid, SIGKILL);
            }
            usleep(100_000);
        } while (microtime(true) < $deadline);
    }

    /** The HTTP status of the health route (0 = no answer). */
    private function probe(): int
    {
        $handle = curl_init($this->url('/up'));
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 1,
            CURLOPT_TIMEOUT => 2,
        ]);
        curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        return $status;
    }
}
