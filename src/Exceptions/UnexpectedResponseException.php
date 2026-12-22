<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

use RuntimeException;

/**
 * The API answered with something the SDK cannot read, e.g. no JSON.
 */
class UnexpectedResponseException extends RuntimeException implements PodscribeException
{
}
