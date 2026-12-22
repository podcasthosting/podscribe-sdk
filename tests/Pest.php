<?php

declare(strict_types=1);

use Http\Mock\Client;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Podcasthosting\Podscribe\Config;
use Podcasthosting\Podscribe\Http\Connector;
use Podcasthosting\Podscribe\Podscribe;
use Psr\Http\Message\RequestInterface;

/**
 * A client that answers with the queued responses and keeps the requests.
 */
function mockClient(Response ...$responses): Client
{
    $client = new Client(new Psr17Factory());

    foreach ($responses as $response) {
        $client->addResponse($response);
    }

    return $client;
}

function podscribe(Client $client, string $baseUrl = 'https://podscribe.test/api/v1'): Podscribe
{
    $factory = new Psr17Factory();

    return new Podscribe(new Config('1|secret', $baseUrl), $client, $factory, $factory);
}

function connector(Client $client): Connector
{
    $factory = new Psr17Factory();

    return new Connector(new Config('1|secret', 'https://podscribe.test/api/v1'), $client, $factory, $factory);
}

/**
 * @param array<mixed> $body
 * @param array<string, string> $headers
 */
function json(array $body, int $status = 200, array $headers = []): Response
{
    return new Response($status, ['Content-Type' => 'application/json'] + $headers, json_encode($body, JSON_THROW_ON_ERROR));
}

/**
 * @return array<mixed>
 */
function requestJson(RequestInterface $request): array
{
    $request->getBody()->rewind();

    return json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
}

/**
 * @param array<string, mixed> $overrides
 * @return array<string, mixed>
 */
function transcriptionData(array $overrides = []): array
{
    return $overrides + [
        'id' => 7,
        'title' => 'Folge 12',
        'original_filename' => 'folge-12.mp3',
        'status' => 'completed',
        'language' => 'de',
        'duration_seconds' => 600,
        'charged_cents_per_minute' => 5,
        'error_message' => null,
        'shownotes' => '<p>Über Kaffee</p>',
        'title_suggestions' => ['Kaffee für Einsteiger', 'Die perfekte Röstung'],
        'chapters' => [['id' => 1, 'start_time' => 65, 'start_time_formatted' => '00:01:05', 'title' => 'Röstung', 'summary' => null]],
        'transcribed_at' => '2026-12-21T10:00:00.000000Z',
        'created_at' => '2026-12-21T09:50:00.000000Z',
        'updated_at' => '2026-12-21T10:00:00.000000Z',
    ];
}

/**
 * @return array<string, mixed>
 */
function transcriptData(): array
{
    return [
        'version' => str_repeat('a', 40),
        'speakers' => ['SPEAKER_00' => 'Speaker 1', 'SPEAKER_01' => 'Speaker 2'],
        'cues' => [
            ['start' => 0.0, 'end' => 1.0, 'speaker' => 'SPEAKER_00', 'text' => 'Hallo zusammen.'],
            ['start' => 1.2, 'end' => 2.4, 'speaker' => 'SPEAKER_01', 'text' => 'Schön, hier zu sein.'],
        ],
    ];
}

/**
 * @param list<array<string, mixed>> $items
 * @return array<string, mixed>
 */
function page(array $items, int $currentPage = 1, int $lastPage = 1): array
{
    return ['data' => $items, 'meta' => ['current_page' => $currentPage, 'last_page' => $lastPage, 'per_page' => 15, 'total' => count($items)]];
}
