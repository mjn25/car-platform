<?php

namespace Tests\Feature\Core;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A §۹ / A-T24: هدرهای امنیتی و noindex مسیرهای خصوصی.
 */
final class SecurityHeadersTest extends TestCase
{
    #[Test]
    public function a_t24_security_headers_applied_on_public_responses(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy');
        $this->assertStringContainsString('Report-Only', 'Content-Security-Policy-Report-Only');
        $this->assertTrue($response->headers->has('Content-Security-Policy-Report-Only'));
    }

    #[Test]
    public function a_t24_noindex_on_private_paths_even_when_not_found(): void
    {
        // /login هنوز وجود ندارد (B/S2) ولی middleware باید روی 404 هم اعمال شود
        $response = $this->get('/login');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $response = $this->get('/admin');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $response = $this->get('/panel/sub-page');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    #[Test]
    public function public_pages_are_not_noindexed(): void
    {
        $response = $this->get('/');
        $this->assertFalse($response->headers->has('X-Robots-Tag'));
    }

    #[Test]
    public function every_response_has_request_id_header(): void
    {
        $response = $this->get('/');

        $requestId = $response->headers->get('X-Request-Id');
        $this->assertNotEmpty($requestId);
        $this->assertSame(26, mb_strlen($requestId)); // ULID
    }

    #[Test]
    public function hsts_only_in_production(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
    }
}
