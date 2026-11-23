<?php

namespace App\Modules\Ads\Support;

use RuntimeException;

/**
 * Non-field submit failure: already submitted (idempotency, E-T03) or
 * exceeded limits with a retry time (E-T18).
 */
final class AdSubmitException extends RuntimeException {}
