<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

/**
 * HTTP 5xx: An error on the side of Podscribe. Retrying later may help.
 */
class ServerException extends ApiException
{
}
