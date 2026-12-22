<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

use RuntimeException;

/**
 * A transcription that was waited for did not finish in time. It keeps running on the server.
 */
class TimeoutException extends RuntimeException implements PodscribeException
{
}
