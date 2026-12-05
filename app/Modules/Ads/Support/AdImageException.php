<?php

namespace App\Modules\Ads\Support;

use RuntimeException;

/**
 * The picture request as a whole is refused (no file chosen, an order that
 * is not the exact set, a published ad under the min_images floor). The
 * controller catches ONLY this — a database error must never be turned into
 * a polite message (E-T23 rollback test).
 */
final class AdImageException extends RuntimeException {}
