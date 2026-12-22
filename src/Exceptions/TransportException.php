<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

use RuntimeException;

/**
 * The request did not reach the API or got no answer, e.g. because of a network error or a timeout.
 */
class TransportException extends RuntimeException implements PodscribeException
{
}
