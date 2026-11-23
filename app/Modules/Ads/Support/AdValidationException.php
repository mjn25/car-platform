<?php

namespace App\Modules\Ads\Support;

use RuntimeException;

/**
 * Field-level validation failure — carries [field => message].
 */
final class AdValidationException extends RuntimeException
{
    /** @param  array<string, string>  $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct((string) (reset($errors) ?: 'ad validation failed'));
    }
}
