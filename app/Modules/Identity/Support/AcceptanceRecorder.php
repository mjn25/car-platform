<?php

namespace App\Modules\Identity\Support;

use App\Modules\Core\Support\Audit\Actor;
use App\Modules\Core\Support\Audit\AuditLogger;
use App\Modules\Core\Support\Audit\Subject;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * B §6/§6.B1: writing the acceptance rows for the documents the user has
 * seen (register step and re-acceptance step share this one path).
 *
 * - One row per document, with the exact body_sha256 that was displayed.
 * - terms.accepted audit log per row, meta without any PII.
 * - Must run INSIDE the caller's transaction: rows + critical logs are
 *   atomic with the rest of the flow (B-T22).
 */
final class AcceptanceRecorder
{
    /** @param array<int, object> $docs terms docs (Core module) */
    public static function record(Request $request, User $user, array $docs): void
    {
        foreach ($docs as $doc) {
            DB::table('terms_acceptances')->insert([
                'user_id' => (int) $user->id,
                'terms_document_id' => (int) $doc->id,
                'type' => (string) $doc->type,
                'version' => (string) $doc->version,
                'body_sha256' => (string) $doc->body_sha256,
                'ip' => (string) $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'accepted_at' => Carbon::now('UTC'),
            ]);

            AuditLogger::record(
                'terms.accepted',
                Actor::user((int) $user->id),
                Subject::make('terms_document', (int) $doc->id),
                [
                    'type' => (string) $doc->type,
                    'version' => (string) $doc->version,
                    'body_sha256' => (string) $doc->body_sha256,
                ],
                true
            );
        }
    }
}
