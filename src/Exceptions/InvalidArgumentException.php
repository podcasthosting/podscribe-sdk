<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

/**
 * An argument was refused before any request was sent, e.g. a file that does not exist.
 */
class InvalidArgumentException extends \InvalidArgumentException implements PodscribeException
{
}
