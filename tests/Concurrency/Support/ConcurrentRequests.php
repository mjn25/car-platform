<?php

namespace Tests\Concurrency\Support;

/**
 * A burst of HTTP requests started at the same instant (curl_multi) against
 * the built-in server — the parallel part of a concurrency test.
 */
final class ConcurrentRequests
{
    /**
     * @param  list<array{method: string, uri: string, fields: array<string, mixed>}>  $requests
     * @return list<array{status: int, location: string, body: string}> one answer per request, in the same order
     */
    public static function send(string $baseUrl, array $requests, string $cookie, string $csrfToken): array
    {
        $multi = curl_multi_init();
        $handles = [];

        foreach ($requests as $index => $request) {
            $fields = $request['fields'];
            $method = strtoupper($request['method']);

            $handle = curl_init($baseUrl.$request['uri']);
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 120,
                CURLOPT_COOKIE => $cookie,
                CURLOPT_USERAGENT => 'car-platform-concurrency-test',
                CURLOPT_HTTPHEADER => ['X-CSRF-TOKEN: '.$csrfToken, 'Expect:'],
            ]);
            if ($method !== 'GET') {
                curl_setopt($handle, CURLOPT_CUSTOMREQUEST, $method);
                curl_setopt($handle, CURLOPT_POSTFIELDS, self::flatten($fields));
            }

            curl_multi_add_handle($multi, $handle);
            $handles[$index] = $handle;
        }

        // every handle is registered before the first exec: they all start in the same kick
        do {
            curl_multi_exec($multi, $running);
            curl_multi_select($multi, 1.0);
        } while ($running > 0);

        $answers = [];
        foreach ($handles as $index => $handle) {
            curl_multi_info_read($multi);
            $answers[$index] = [
                'status' => (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
                'location' => (string) parse_url((string) curl_getinfo($handle, CURLINFO_REDIRECT_URL), PHP_URL_PATH),
                'body' => (string) curl_multi_getcontent($handle),
            ];
            curl_multi_remove_handle($multi, $handle);
            curl_close($handle);
        }
        curl_multi_close($multi);
        ksort($answers);

        return array_values($answers);
    }

    /**
     * ['images' => [CURLFile, ...], 'ids' => [3, 1, 2]] → ['images[0]' => ..., 'ids[0]' => 3, ...]
     *
     * @param  array<string, mixed>  $fields
     * @return array<string, mixed>
     */
    private static function flatten(array $fields, string $prefix = ''): array
    {
        $flat = [];
        foreach ($fields as $key => $value) {
            $name = $prefix === '' ? (string) $key : $prefix.'['.$key.']';
            if (is_array($value)) {
                $flat += self::flatten($value, $name);
            } else {
                $flat[$name] = $value;
            }
        }

        return $flat;
    }
}
