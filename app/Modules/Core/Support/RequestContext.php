<?php

namespace App\Modules\Core\Support;

use Illuminate\Support\Str;

final class RequestContext
{
    private ?string $requestId = null;

    public function setRequestId(string $id): void
    {
        $this->requestId = $id;
    }

    public function requestId(): string
    {
        return $this->requestId ??= self::generateId();
    }

    public static function generateId(): string
    {
        return strtoupper((string) Str::ulid());
    }

    /** request()->ip() only. Forwarded headers are not trusted unless TrustProxies is configured. */
    public function ip(): ?string
    {
        return request()->ip();
    }

    public function userAgent(): ?string
    {
        $ua = request()->userAgent();

        return $ua === null ? null : mb_substr($ua, 0, 255);
    }
}
