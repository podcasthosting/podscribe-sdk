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
    /** @var ResponseInterface */
    private $response;

    /** @var array<mixed> */
    private $body;

    /**
     * @param array<mixed> $body
     */
    final public function __construct(string $message, ResponseInterface $response, array $body = [])
    {
        parent::__construct($message, $response->getStatusCode());

        $this->response = $response;
        $this->body = $body;
    }

    /**
     * Creates the exception that fits the status of the response.
     */
    public static function fromResponse(ResponseInterface $response): self
    {
        $response->getBody()->rewind();
        $decoded = json_decode((string) $response->getBody(), true);
        $body = is_array($decoded) ? $decoded : [];
        $status = $response->getStatusCode();

        $message = isset($body['message']) && is_string($body['message']) && $body['message'] !== ''
            ? $body['message']
            : sprintf('The Podscribe API answered with HTTP %d %s.', $status, $response->getReasonPhrase());

        $class = self::classForStatus($status);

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

    /**
     * @return class-string<self>
     */
    private static function classForStatus(int $status): string
    {
        if ($status === 401) {
            return AuthenticationException::class;
        }

        if ($status === 403) {
            return AuthorizationException::class;
        }

        if ($status === 404) {
            return NotFoundException::class;
        }

        if ($status === 409) {
            return ConflictException::class;
        }

        if ($status === 422) {
            return ValidationException::class;
        }

        if ($status === 429) {
            return RateLimitException::class;
        }

        if ($status >= 500) {
            return ServerException::class;
        }

        return self::class;
    }
}
