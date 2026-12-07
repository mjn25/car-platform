<?php

namespace App\Modules\Identity\Support;

use App\Modules\Identity\Models\UserMessage;
use Illuminate\Database\Eloquent\Builder;

/**
 * J §3.3 — the support inbox. C (admin) is the writer, J the reader; the
 * user cannot reply and the box is read-only. Opening the inbox marks
 * the messages read, which drives the menu's unread counter (J-T10).
 */
final class UserMessageService
{
    private function __construct() {}

    public static function send(int $userId, ?int $adminId, ?int $adId, ?string $subject, string $body): UserMessage
    {
        return UserMessage::query()->create([
            'user_id' => $userId,
            'admin_id' => $adminId,
            'ad_id' => $adId,
            'subject' => $subject,
            'body' => $body,
        ]);
    }

    public static function unreadCount(object $user): int
    {
        return UserMessage::query()->where('user_id', (int) $user->id)->where('is_read', false)->count();
    }

    /** Opening the inbox (or a per-ad slice) marks exactly what was shown. */
    public static function markRead(int $userId, ?int $adId = null): void
    {
        $query = UserMessage::query()->where('user_id', $userId)->where('is_read', false);
        if ($adId !== null) {
            $query->where('ad_id', $adId);
        }
        $query->update(['is_read' => true, 'read_at' => now('UTC')]);
    }

    /** @return Builder<UserMessage> */
    public static function inbox(object $user, ?int $adId = null)
    {
        $query = UserMessage::query()->where('user_id', (int) $user->id)->orderByDesc('created_at');
        if ($adId !== null) {
            $query->where('ad_id', $adId);
        }

        return $query;
    }
}
