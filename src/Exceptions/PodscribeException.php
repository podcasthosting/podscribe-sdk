<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

use Throwable;

/**
 * Implemented by every exception of the SDK, so one catch block handles all of them.
 */
interface PodscribeException extends Throwable
{
}
