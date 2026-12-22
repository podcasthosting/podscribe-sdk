<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

/**
 * HTTP 409: The state does not allow it, e.g. a transcript changed meanwhile or a transcription that is not completed yet.
 */
class ConflictException extends ApiException
{
}
