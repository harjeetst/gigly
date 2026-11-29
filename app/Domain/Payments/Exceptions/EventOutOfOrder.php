<?php

declare(strict_types=1);

namespace App\Domain\Payments\Exceptions;

use RuntimeException;

/** The event depends on one that has not arrived yet; retry later. */
class EventOutOfOrder extends RuntimeException {}
