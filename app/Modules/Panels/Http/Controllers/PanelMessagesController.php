<?php

namespace App\Modules\Panels\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Support\UserMessageService;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;

/**
 * J §3.3 — the support-message inbox. Read-only (no reply), tagged
 * , filterable by ad (`?ad=`), and opening it
 * marks exactly what was shown as read — which drives the unread badge
 * (J-T10). The inbox serves BOTH panels' routes with the same view.
 */
final class PanelMessagesController extends Controller
{
    public function index(Request $request): ViewContract
    {
        $adId = $request->query('ad');
        $adId = is_numeric($adId) ? (int) $adId : null;

        $unread = UserMessageService::unreadCount($request->user());
        $messages = UserMessageService::inbox($request->user(), $adId)
            ->limit(50)
            ->get();
        UserMessageService::markRead((int) $request->user()->id, $adId);

        return view('panel.messages', ['messages' => $messages, 'unread' => $unread, 'adId' => $adId]);
    }
}
