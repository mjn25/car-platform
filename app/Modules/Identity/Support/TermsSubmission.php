<?php

namespace App\Modules\Identity\Support;

use Illuminate\Http\Request;

/**
 * B §6.B1 (B-T20): the posted hidden terms values (doc ids, versions,
 * body_sha256s) must describe exactly the current pending set — otherwise
 * the submission is stale (a new version was published meanwhile) and must
 * be rejected.
 */
final class TermsSubmission
{
    /** @param array<int, object> $docs terms docs (Core module) */
    public static function match(Request $request, array $docs): bool
    {
        $docIds = array_map(intval(...), (array) $request->input('terms_doc_ids', []));
        $versions = (array) $request->input('terms_version_ids', []);
        $shas = (array) $request->input('terms_sha256s', []);

        if (count($docIds) !== count($docs) || count($versions) !== count($docs) || count($shas) !== count($docs)) {
            return false;
        }

        foreach ($docs as $doc) {
            $index = array_search((int) $doc->id, $docIds, true);
            if ($index === false) {
                return false;
            }
            if ((string) $versions[$index] !== (string) $doc->version) {
                return false;
            }
            if ((string) $shas[$index] !== (string) $doc->body_sha256) {
                return false;
            }
        }

        return true;
    }
}
