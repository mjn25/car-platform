<?php

namespace App\Modules\Panels\Support;

use Illuminate\Support\Facades\Lang;
use RuntimeException;

final class BulkTooManyException extends RuntimeException
{
    public function __construct(public readonly int $limit)
    {
        parent::__construct((string) Lang::get('panel.bulk.too_many', ['limit' => $limit]));
    }

    public static function withLimit(int $limit): self
    {
        return new self($limit);
    }
}
