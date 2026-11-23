<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A §6.1: terms/privacy document — versioned, append-only publishing.
 * Once published, no field changes (enforced by TermsService and here).
 */
final class TermsDocument extends Model
{
    public const TYPE_TERMS = 'terms';

    public const TYPE_PRIVACY = 'privacy';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_RETIRED = 'retired';

    protected $table = 'terms_documents';

    public $timestamps = false;

    protected $fillable = [
        'type',
        'version',
        'title',
        'body',
        'body_sha256',
        'status',
        'requires_reacceptance',
        'published_at',
        'effective_at',
        'created_by_admin_id',
        'created_at',
    ];

    protected $casts = [
        'requires_reacceptance' => 'boolean',
        'published_at' => 'datetime:6',
        'effective_at' => 'datetime:6',
        'created_at' => 'datetime:6',
    ];

    protected static function booted(): void
    {
        // A §6.2.1: once published no field changes (publishing goes through
        // TermsService; the draft→published transition inside the service is
        // allowed because the original state is still draft).
        self::updating(function (self $doc): void {
            if ($doc->getOriginal('status') !== self::STATUS_DRAFT) {
                throw new \LogicException(__('terms.errors.immutable'));
            }
        });

        // A §6.2.5: old versions are never deleted (legal evidence).
        self::deleting(function (): void {
            throw new \LogicException(__('terms.errors.immutable'));
        });
    }
}
