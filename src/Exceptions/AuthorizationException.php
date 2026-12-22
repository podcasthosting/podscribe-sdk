<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

/**
 * HTTP 403: The token may not do this, e.g. a read-only token that tries to write, a transcription of another account, an export of an unfinished transcription or an unconfirmed email address.
 */
class AuthorizationException extends ApiException
{
}
