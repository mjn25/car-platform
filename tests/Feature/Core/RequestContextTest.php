<?php

namespace Tests\Feature\Core;

use App\Modules\Core\Support\RequestContext;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RequestContextTest extends TestCase
{
    private const ULID = '/^[0-9A-HJKMNP-TV-Z]{26}$/';

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_t/ctx', function (RequestContext $ctx) {
            return response()->json([
                'request_id' => $ctx->requestId(),
                'ip'         => $ctx->ip(),
                'ua_length'  => mb_strlen((string) $ctx->userAgent()),
            ]);
        });
    }

    public function test_response_has_ulid_request_id_header(): void
    {
        $res = $this->get('/_t/ctx');

        $this->assertMatchesRegularExpression(self::ULID, $res->headers->get('X-Request-Id'));
    }

    public function test_context_request_id_matches_header(): void
    {
        $res = $this->get('/_t/ctx');

        $this->assertSame($res->headers->get('X-Request-Id'), $res->json('request_id'));
    }

    public function test_each_request_gets_a_new_id(): void
    {
        $a = $this->get('/_t/ctx')->headers->get('X-Request-Id');
        $b = $this->get('/_t/ctx')->headers->get('X-Request-Id');

        $this->assertNotSame($a, $b);
    }

    public function test_client_supplied_request_id_is_ignored(): void
    {
        $res = $this->withHeader('X-Request-Id', 'attacker-value')->get('/_t/ctx');

        $this->assertNotSame('attacker-value', $res->headers->get('X-Request-Id'));
        $this->assertMatchesRegularExpression(self::ULID, $res->headers->get('X-Request-Id'));
    }

    public function test_forwarded_headers_are_not_trusted(): void
    {
        $res = $this->withHeaders([
            'X-Forwarded-For' => '203.0.113.9',
            'X-Real-IP'       => '203.0.113.9',
        ])->get('/_t/ctx');

        $this->assertSame('127.0.0.1', $res->json('ip'));
    }

    public function test_user_agent_is_truncated_to_255(): void
    {
        $res = $this->withHeader('User-Agent', str_repeat('a', 400))->get('/_t/ctx');

        $this->assertSame(255, $res->json('ua_length'));
    }
}