<?php

namespace App\Modules\Packages\Support;

use RuntimeException;

/** M §6.1.3 — payments are still OFF; no payment may be created. */
final class PaymentsDisabledException extends RuntimeException {}
