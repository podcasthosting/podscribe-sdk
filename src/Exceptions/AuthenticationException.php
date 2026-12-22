<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

/**
 * HTTP 401: The token is missing, wrong or revoked.
 */
class AuthenticationException extends ApiException
{
}
