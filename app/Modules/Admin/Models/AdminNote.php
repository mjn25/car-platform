<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * C §5.5: internal admin notes — append-only. Updates and deletes throw;
 * notes are rendered ONLY inside admin views (never to end users).
 *
 * @property int $id
 * @property string $subject_type
 * @property int $subject_id
 * @property int $admin_id
 * @property string $body
 */
final class AdminNote extends Model
{
    public const SUBJECT_USER = 'user';

    public const SUBJECT_AD = 'ad';

    protected $table = 'admin_notes';

    public $timestamps = false;

    protected $fillable = ['subject_type', 'subject_id', 'admin_id', 'body', 'created_at'];

    protected static function booted(): void
    {
        self::updating(function (self $note): void {
            throw new \RuntimeException('admin_notes are append-only; row '.$note->id.' cannot be updated.');
        });

        self::deleting(function (self $note): void {
            throw new \RuntimeException('admin_notes are append-only; row '.$note->id.' cannot be deleted.');
        });
    }
}
