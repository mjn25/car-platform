<?php

namespace Tests\Concurrency\Ads;

use App\Modules\Ads\Models\Ad;
use App\Modules\Identity\Models\User;
use finfo;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Concurrency\Support\BuiltInServer;
use Tests\Concurrency\Support\ConcurrentRequests;
use Tests\Feature\Ads\AdImageTestCase;
use Tests\Support\ImageFixtures;

/**
 * E §9.1 step 10 — the locking half of E-T32, and E-T33 under parallel
 * requests (US-E-03/04). NOT part of the default suites: phpunit.xml runs on
 * SQLite, which has no row locks, and skipping is forbidden — so these tests
 * refuse to run on anything but a MySQL test database.
 *
 *   bash /home/z/my-project/scripts/run-mysql-tests.sh
 *
 * The requests go through a real HTTP server with parallel workers
 * (tests/Concurrency/server.php): the transactions overlap in separate
 * processes against the same database.
 */
final class AdImageConcurrencyTest extends AdImageTestCase
{
    /**
     * No wrapping transaction: every row the test writes is committed at
     * once, because the requests are served by other processes.
     *
     * @var array<int, string>|null
     */
    protected ?array $connectionsToTransact = [];

    private ?BuiltInServer $server = null;

    private string $mediaRoot = '';

    /** Runs before migrate:fresh: never on SQLite, never on a database that is not a test database. */
    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();
        $database = (string) $connection->getDatabaseName();

        if ($connection->getDriverName() !== 'mysql') {
            throw new RuntimeException(
                'tests/Concurrency runs on MySQL only (row locks): use bash scripts/run-mysql-tests.sh'
            );
        }
        if (! str_contains($database, 'test')) {
            throw new RuntimeException("refusing to migrate the database '{$database}': not a test database");
        }
    }

    protected function setUp(): void
    {
        // nothing is rolled back between tests: every test starts from an empty database
        RefreshDatabaseState::$migrated = false;

        parent::setUp();

        $this->mediaRoot = sys_get_temp_dir().'/car-platform-concurrency-'.bin2hex(random_bytes(6));
        if (! mkdir($this->mediaRoot, 0775)) {
            throw new RuntimeException('could not create '.$this->mediaRoot);
        }
        $this->server = BuiltInServer::start($this->mediaRoot);

        // this process reads the directory the server workers write to
        Storage::forgetDisk('public_media');
        config()->set('filesystems.disks.public_media.root', $this->mediaRoot);
    }

    protected function tearDown(): void
    {
        $this->server?->stop();
        Storage::forgetDisk('public_media');
        if ($this->mediaRoot !== '') {
            File::deleteDirectory($this->mediaRoot);
        }
        parent::tearDown();
    }

    #[Test]
    public function e_t32_parallel_uploads_never_exceed_ads_max_images_and_never_share_a_position(): void
    {
        $this->setSetting('ads.max_images', 5);

        // three rounds: each a fresh owner and a burst of 8 requests × 2 files for 5 places
        for ($round = 1; $round <= 3; $round++) {
            $owner = $this->makeUser();
            $ad = $this->draftAd($owner);
            [$cookie, $token] = $this->browser($owner);

            $requests = array_fill(0, 8, self::uploadRequest($ad, 'car-640x480.jpg', 'car-640x480.png'));
            $this->assertEveryRequestReachedThePanel(ConcurrentRequests::send($this->server->url(''), $requests, $cookie, $token));

            $rows = DB::table('ad_images')->where('ad_id', $ad->id)->orderBy('position')->get();
            $this->assertCount(5, $rows, "round {$round}: rows of the ad");
            $this->assertSame([1, 2, 3, 4, 5], $rows->pluck('position')->map(static fn ($position): int => (int) $position)->all(), "round {$round}: positions");
            $this->assertSame(5, DB::table('audit_logs')->where('event_type', 'ad.image_added')->where('subject_id', $ad->id)->count());
        }

        $this->assertCount(3 * 5 * 3, Storage::disk('public_media')->allFiles()); // 3 rounds × 5 pictures × 3 versions
    }

    #[Test]
    public function the_last_free_place_goes_to_exactly_one_of_the_parallel_uploads(): void
    {
        $this->setSetting('ads.max_images', 5);
        $owner = $this->makeUser();
        $ad = $this->draftAd($owner);
        $this->actingAs($owner);
        $this->upload($ad, [
            ImageFixtures::upload('car-640x480.jpg'), ImageFixtures::upload('car-640x480.png'),
            ImageFixtures::upload('car-640x480.webp'), ImageFixtures::upload('car-640x480.jpg'),
        ])->assertRedirect();
        $this->assertSame([1, 2, 3, 4], $this->positions($ad));

        [$cookie, $token] = $this->browser($owner);
        $requests = array_fill(0, 4, self::uploadRequest($ad, 'car-640x480.png'));
        $this->assertEveryRequestReachedThePanel(ConcurrentRequests::send($this->server->url(''), $requests, $cookie, $token));

        $this->assertSame([1, 2, 3, 4, 5], $this->positions($ad));
        $this->assertCount(15, Storage::disk('public_media')->allFiles());
    }

    #[Test]
    public function e_t33_parallel_deletes_on_a_published_ad_respect_the_min_images_floor(): void
    {
        $this->setSetting('ads.min_images', 2);
        $owner = $this->makeUser();
        $ad = $this->activeAd(3, $owner);
        [$cookie, $token] = $this->browser($owner);

        // three pictures, a floor of two: whatever the order, exactly one delete may succeed
        $requests = array_map(
            static fn (int $imageId): array => ['method' => 'DELETE', 'uri' => self::imagesUri($ad)."/{$imageId}", 'fields' => []],
            $this->liveIds($ad),
        );
        $this->assertEveryRequestReachedThePanel(ConcurrentRequests::send($this->server->url(''), $requests, $cookie, $token));

        $this->assertSame([1, 2], $this->positions($ad));
        $this->assertSame(Ad::STATUS_PENDING_REVIEW, $ad->fresh()->status); // ONE edit → T12, once
        $this->assertSame(1, DB::table('ad_revisions')->where('ad_id', $ad->id)->count());
        $this->assertSame(1, DB::table('ad_status_history')->where('ad_id', $ad->id)
            ->where('from_status', Ad::STATUS_ACTIVE)->where('to_status', Ad::STATUS_PENDING_REVIEW)->count());
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'ad.image_removed')->where('subject_id', $ad->id)->count());
    }

    #[Test]
    public function a_parallel_upload_and_reorder_keep_the_positions_unique(): void
    {
        $this->setSetting('ads.max_images', 8);
        $owner = $this->makeUser();
        $ad = $this->draftAd($owner);
        $this->actingAs($owner);
        $this->upload($ad, [
            ImageFixtures::upload('car-640x480.jpg'), ImageFixtures::upload('car-640x480.png'), ImageFixtures::upload('car-640x480.webp'),
        ])->assertRedirect();
        [$a, $b, $c] = $this->liveIds($ad);

        [$cookie, $token] = $this->browser($owner);
        $requests = [
            self::uploadRequest($ad, 'car-640x480.jpg'),
            self::reorderRequest($ad, [$c, $a, $b]),
            self::uploadRequest($ad, 'car-640x480.png'),
            self::reorderRequest($ad, [$b, $c, $a]),
            self::uploadRequest($ad, 'car-640x480.webp'),
            self::uploadRequest($ad, 'car-640x480.jpg'),
            self::reorderRequest($ad, [$a, $b, $c]),
        ];
        $this->assertEveryRequestReachedThePanel(ConcurrentRequests::send($this->server->url(''), $requests, $cookie, $token));

        $this->assertSame([1, 2, 3, 4, 5, 6, 7], $this->positions($ad));
        $this->assertEqualsCanonicalizing([$a, $b, $c], array_values(array_intersect($this->liveIds($ad), [$a, $b, $c]))); // the first three are still there
    }

    /**
     * @param  list<array{status: int, location: string}>  $answers
     */
    private function assertEveryRequestReachedThePanel(array $answers): void
    {
        $this->assertNotEmpty($answers);
        foreach ($answers as $index => $answer) {
            $this->assertSame(302, $answer['status'], "request #{$index}: HTTP {$answer['status']}");
            $this->assertStringStartsWith('/panel/ads/', $answer['location'], "request #{$index}: redirected to {$answer['location']}");
        }
    }

    /** @return array{0: string, 1: string} the cookie header and the CSRF token of a browser logged in as the user */
    private function browser(User $user): array
    {
        $token = Str::random(40);
        $sessionId = Str::random(40);

        DB::table('sessions')->insert([
            'id' => $sessionId,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'car-platform-concurrency-test',
            'payload' => base64_encode(serialize([
                '_token' => $token,
                Auth::guard('web')->getName() => $user->id,
            ])),
            'last_activity' => time(),
        ]);

        return [
            config('session.cookie').'='.app('encrypter')->encrypt($sessionId, false),
            $token,
        ];
    }

    private static function imagesUri(Ad $ad): string
    {
        return "/panel/ads/{$ad->id}/images";
    }

    /** @return array{method: string, uri: string, fields: array<string, mixed>} */
    private static function uploadRequest(Ad $ad, string ...$fixtures): array
    {
        return [
            'method' => 'POST',
            'uri' => self::imagesUri($ad),
            'fields' => ['images' => array_map(static fn (string $fixture): CURLFile => self::file($fixture), $fixtures)],
        ];
    }

    /**
     * @param  list<int>  $ids
     * @return array{method: string, uri: string, fields: array<string, mixed>}
     */
    private static function reorderRequest(Ad $ad, array $ids): array
    {
        return ['method' => 'PATCH', 'uri' => self::imagesUri($ad).'/order', 'fields' => ['ids' => $ids]];
    }

    private static function file(string $fixture): CURLFile
    {
        $path = ImageFixtures::path($fixture);

        return new CURLFile($path, (string) (new finfo(FILEINFO_MIME_TYPE))->file($path), basename($fixture));
    }
}
