<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

/**
 * HTTP 429: Too many requests (60 per minute) or AI runs (5 per hour).
 */
class RateLimitException extends ApiException
{
    /**
     * Seconds to wait before the next try, from the Retry-After header; null when it is missing.
     */
    public function getRetryAfter(): ?int
    {
        $header = $this->getResponse()->getHeaderLine('Retry-After');

        return ctype_digit($header) ? (int) $header : null;
    }
}
