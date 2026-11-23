<?php

namespace Tests\Feature\Core;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_t/public', fn () => 'ok');
        foreach (self::privatePaths() as [$path]) {
            Route::middleware('web')->get($path, fn () => 'ok');
        }
    }

    // A-T24 (بخش عمومی)
    public function test_public_response_has_base_security_headers(): void
    {
        $res = $this->get('/_t/public');

        $res->assertHeader('X-Content-Type-Options', 'nosniff');
        $res->assertHeader('X-Frame-Options', 'DENY');
        $res->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotEmpty($res->headers->get('Permissions-Policy'));
    }

    public function test_public_response_is_indexable_and_cacheable(): void
    {
        $res = $this->get('/_t/public');

        $this->assertNull($res->headers->get('X-Robots-Tag'));
        $this->assertStringNotContainsString('no-store', (string) $res->headers->get('Cache-Control'));
    }

    // A-T24 (بخش خصوصی) و B-T32
    #[DataProvider('privatePaths')]
    public function test_private_paths_are_noindex_and_no_store(string $path): void
    {
        $res = $this->get($path);

        $res->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
    }

    public static function privatePaths(): array
    {
        return [
            ['/login'],
            ['/auth/otp/verify'],
            ['/register/complete'],
            ['/account/profile'],
            ['/panel/ads/1/edit'],
            ['/admin/login'],
            ['/terms/accept'],
        ];
    }

    public function test_hsts_only_in_production_over_https(): void
    {
        $this->assertNull($this->get('https://localhost/_t/public')->headers->get('Strict-Transport-Security'));

        $this->app['env'] = 'production';

        $this->assertNotNull($this->get('https://localhost/_t/public')->headers->get('Strict-Transport-Security'));
        $this->assertNull($this->get('http://localhost/_t/public')->headers->get('Strict-Transport-Security'));
    }

    public function test_csp_is_report_only_when_enabled(): void
    {
        config(['security.csp.enabled' => true]);

        $res = $this->get('/_t/public');

        $this->assertStringContainsString("default-src 'self'", (string) $res->headers->get('Content-Security-Policy-Report-Only'));
        $this->assertNull($res->headers->get('Content-Security-Policy'));
    }

    public function test_csp_is_off_when_disabled(): void
    {
        config(['security.csp.enabled' => false]);

        $res = $this->get('/_t/public');

        $this->assertNull($res->headers->get('Content-Security-Policy-Report-Only'));
        $this->assertNull($res->headers->get('Content-Security-Policy'));
    }

    public function test_force_https_redirects_in_production(): void
    {
        $this->app['env'] = 'production';

        $res = $this->get('http://localhost/_t/public');

        $res->assertStatus(301);
        $this->assertSame('https://localhost/_t/public', $res->headers->get('Location'));
    }

    public function test_force_https_does_nothing_outside_production(): void
    {
        $this->get('http://localhost/_t/public')->assertOk();
    }

    public function test_force_https_does_not_trust_forwarded_proto(): void
    {
        $this->app['env'] = 'production';

        $res = $this->withHeader('X-Forwarded-Proto', 'https')->get('http://localhost/_t/public');

        $res->assertStatus(301);
    }

    public function test_force_https_does_not_redirect_secure_requests(): void
    {
        $this->app['env'] = 'production';

        $this->get('https://localhost/_t/public')->assertOk();
    }
}
