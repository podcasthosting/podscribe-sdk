<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe;

use Podcasthosting\Podscribe\Http\Connector;
use Podcasthosting\Podscribe\Resources\Account;
use Podcasthosting\Podscribe\Resources\Billing;
use Podcasthosting\Podscribe\Resources\Transcriptions;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * The client of the Podscribe API.
 *
 *     $podscribe = Podscribe::fromEnv(__DIR__);
 *     $transcription = $podscribe->transcriptions->upload('episode.mp3');
 */
final readonly class Podscribe
{
    public const VERSION = '1.0.0';

    public Account $account;

    public Transcriptions $transcriptions;

    public Billing $billing;

    /**
     * The HTTP client and the factories are found on their own (PSR-18/PSR-17 discovery)
     * when they are not given.
     */
    public function __construct(
        Config $config,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        $connector = new Connector($config, $httpClient, $requestFactory, $streamFactory);

        $this->account = new Account($connector);
        $this->transcriptions = new Transcriptions($connector);
        $this->billing = new Billing($connector);
    }

    /**
     * A client with the token and, optionally, another base URL such as a staging instance.
     */
    public static function withToken(#[\SensitiveParameter] string $token, ?string $baseUrl = null, ?ClientInterface $httpClient = null): self
    {
        return new self(new Config($token, $baseUrl), $httpClient);
    }

    /**
     * A client with PODSCRIBE_API_TOKEN and PODSCRIBE_BASE_URL from the environment or a .env file.
     *
     * @param string|null $directory The directory of the .env file; null reads only the environment.
     */
    public static function fromEnv(?string $directory = null, string $file = '.env', ?ClientInterface $httpClient = null): self
    {
        return new self(Config::fromEnvironment($directory, $file), $httpClient);
    }
}
