<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

use Psr\Http\Message\ResponseInterface;
use RuntimeException;

/**
 * The API answered with an error status. Its subclasses name the common cases.
 */
class ApiException extends RuntimeException implements PodscribeException
{
    /**
     * @param array<mixed> $body The decoded JSON body of the error response.
     */
    final public function __construct(
        string $message,
        private readonly ResponseInterface $response,
        private readonly array $body = [],
    ) {
        parent::__construct($message, $response->getStatusCode());
    }

    /**
     * Creates the exception that fits the status of the response.
     */
    public static function fromResponse(ResponseInterface $response): static
    {
        $response->getBody()->rewind();
        $decoded = json_decode((string) $response->getBody(), true);
        $body = is_array($decoded) ? $decoded : [];
        $status = $response->getStatusCode();

        $message = isset($body['message']) && is_string($body['message']) && $body['message'] !== ''
            ? $body['message']
            : sprintf('The Podscribe API answered with HTTP %d %s.', $status, $response->getReasonPhrase());

        $class = match (true) {
            $status === 401 => AuthenticationException::class,
            $status === 403 => AuthorizationException::class,
            $status === 404 => NotFoundException::class,
            $status === 409 => ConflictException::class,
            $status === 422 => ValidationException::class,
            $status === 429 => RateLimitException::class,
            $status >= 500 => ServerException::class,
            default => static::class,
        };

        return new $class($message, $response, $body);
    }

    public function getStatusCode(): int
    {
        return $this->response->getStatusCode();
    }

    public function getResponse(): ResponseInterface
    {
        return $this->response;
    }

    /**
     * The decoded JSON body of the error response; empty if it was no JSON.
     *
     * @return array<mixed>
     */
    public function getBody(): array
    {
        return $this->body;
    }
}
