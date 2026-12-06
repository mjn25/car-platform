<?php

namespace App\Modules\Ads\Support;

use RuntimeException;

/**
 * C §5.4/§8.4 (C-T19): another admin holds a live claim on the ad. The
 * review page shows the in-review notice; the mutation endpoints answer
 * 403 while the claim is live.
 */
final class AdClaimException extends RuntimeException {}
