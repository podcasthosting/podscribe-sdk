<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Http;

use Http\Discovery\Exception\NotFoundException as DiscoveryNotFoundException;
use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Podcasthosting\Podscribe\Config;
use Podcasthosting\Podscribe\Exceptions\ApiException;
use Podcasthosting\Podscribe\Exceptions\ConfigurationException;
use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Exceptions\TransportException;
use Podcasthosting\Podscribe\Exceptions\UnexpectedResponseException;
use Podcasthosting\Podscribe\Models\Download;
use Podcasthosting\Podscribe\Podscribe;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Sends the requests of the resources and turns error answers into exceptions.
 *
 * @internal
 */
final class Connector
{
    private Config $config;

    private ClientInterface $client;

    private RequestFactoryInterface $requestFactory;

    private StreamFactoryInterface $streamFactory;

    public function __construct(
        Config $config,
        ?ClientInterface $client = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null
    ) {
        $this->config = $config;

        try {
            $this->client = $client ?? Psr18ClientDiscovery::find();
            $this->requestFactory = $requestFactory ?? Psr17FactoryDiscovery::findRequestFactory();
            $this->streamFactory = $streamFactory ?? Psr17FactoryDiscovery::findStreamFactory();
        } catch (DiscoveryNotFoundException $exception) {
            throw new ConfigurationException('No PSR-18 HTTP client was found. Install one, e.g. composer require guzzlehttp/guzzle.', 0, $exception);
        }
    }

    public function getStreamFactory(): StreamFactoryInterface
    {
        return $this->streamFactory;
    }

    /**
     * @param array<string, scalar|null> $query
     * @return array<mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->decode($this->send($this->request('GET', $path, $query)));
    }

    /**
     * @param array<mixed>|null $json
     * @return array<mixed>
     */
    public function sendJson(string $method, string $path, ?array $json = null): array
    {
        $request = $this->request($method, $path);

        if ($json !== null) {
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streamFactory->createStream($this->encode($json)));
        }

        return $this->decode($this->send($request));
    }

    public function delete(string $path): void
    {
        $this->send($this->request('DELETE', $path));
    }

    /**
     * @return array<mixed>
     */
    public function upload(string $path, MultipartFile $file): array
    {
        $request = $this->request('POST', $path)
            ->withHeader('Content-Type', $file->getContentType())
            ->withBody($file->getStream());

        return $this->decode($this->send($request));
    }

    public function download(string $path): Download
    {
        $response = $this->send($this->request('GET', $path)->withHeader('Accept', '*/*'));

        return new Download(
            $response->getBody(),
            $response->getHeaderLine('Content-Type'),
            self::filename($response->getHeaderLine('Content-Disposition'), basename($path))
        );
    }

    /**
     * @param array<string, scalar|null> $query
     */
    private function request(string $method, string $path, array $query = []): RequestInterface
    {
        $query = array_filter($query, static function ($value): bool {
            return $value !== null && $value !== '';
        });

        $uri = $this->config->getBaseUrl().'/'.ltrim($path, '/');

        if ($query !== []) {
            $uri .= '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return $this->requestFactory->createRequest($method, $uri)
            ->withHeader('Authorization', 'Bearer '.$this->config->getToken())
            ->withHeader('Accept', 'application/json')
            ->withHeader('User-Agent', 'podscribe-php-sdk/'.Podscribe::VERSION.' PHP/'.PHP_VERSION);
    }

    private function send(RequestInterface $request): ResponseInterface
    {
        try {
            $response = $this->client->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new TransportException(sprintf('The request to %s failed: %s', $request->getUri(), $exception->getMessage()), 0, $exception);
        }

        if ($response->getStatusCode() >= 400) {
            throw ApiException::fromResponse($response);
        }

        return $response;
    }

    /**
     * @return array<mixed>
     */
    private function decode(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();

        if ($body === '') {
            return [];
        }

        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            throw new UnexpectedResponseException(sprintf('The API answered with HTTP %d, but not with JSON.', $response->getStatusCode()));
        }

        return $decoded;
    }

    /**
     * @param array<mixed> $data
     */
    private function encode(array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);

        if ($json === false) {
            throw new InvalidArgumentException('The request data cannot be encoded as JSON: '.json_last_error_msg());
        }

        return $json;
    }

    private static function filename(string $disposition, string $fallback): string
    {
        if (preg_match("/filename\\*=UTF-8''([^;]+)/i", $disposition, $matches) === 1) {
            return basename(rawurldecode($matches[1]));
        }

        if (preg_match('/filename="?([^";]+)"?/i', $disposition, $matches) === 1) {
            return basename($matches[1]);
        }

        return $fallback;
    }
}
