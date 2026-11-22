<?php

namespace App\Modules\Core\Support;

use Illuminate\Support\Str;

/**
 * A §۸: زمینه درخواست — IP واقعی (بدون اعتماد به forwarded headers)، UA بریده‌شده، شناسه درخواست.
 * request_id در middleware اول تولید و در هدر X-Request-Id برگردانده می‌شود.
 */
final class RequestContext
{
    private ?string $requestId = null;

    public function __construct()
    {
        $this->requestId = Str::ulid()->toBase32();
    }

    public function ip(): ?string
    {
        return request()->ip();
    }

    /** UA به ۲۵۵ نویسه بریده می‌شود. */
    public function userAgent(): ?string
    {
        $ua = request()->userAgent();

        return $ua === null ? null : mb_substr($ua, 0, 255);
    }

    public function requestId(): string
    {
        return $this->requestId ??= Str::ulid()->toBase32();
    }
}
