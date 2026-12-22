<?php

declare(strict_types=1);

use Http\Client\Exception\NetworkException;
use Nyholm\Psr7\Request;
use Nyholm\Psr7\Response;
use Podcasthosting\Podscribe\Exceptions\ApiException;
use Podcasthosting\Podscribe\Exceptions\AuthenticationException;
use Podcasthosting\Podscribe\Exceptions\AuthorizationException;
use Podcasthosting\Podscribe\Exceptions\ConflictException;
use Podcasthosting\Podscribe\Exceptions\NotFoundException;
use Podcasthosting\Podscribe\Exceptions\PodscribeException;
use Podcasthosting\Podscribe\Exceptions\RateLimitException;
use Podcasthosting\Podscribe\Exceptions\ServerException;
use Podcasthosting\Podscribe\Exceptions\TransportException;
use Podcasthosting\Podscribe\Exceptions\UnexpectedResponseException;
use Podcasthosting\Podscribe\Exceptions\ValidationException;

test('an error status becomes its exception with the message of the api', function (int $status, string $class) {
    $client = mockClient(json(['message' => 'Nicht erlaubt.'], $status));

    try {
        podscribe($client)->transcriptions()->get(7);
        $this->fail('No exception was thrown.');
    } catch (ApiException $exception) {
        expect($exception)->toBeInstanceOf($class)
            ->toBeInstanceOf(PodscribeException::class)
            ->and($exception->getMessage())->toBe('Nicht erlaubt.')
            ->and($exception->getStatusCode())->toBe($status);
    }
})->with([
    [401, AuthenticationException::class],
    [403, AuthorizationException::class],
    [404, NotFoundException::class],
    [409, ConflictException::class],
    [500, ServerException::class],
    [503, ServerException::class],
    [418, ApiException::class],
]);

test('a validation error lists the messages per field', function () {
    $client = mockClient(json(['message' => 'Guthaben reicht nicht.', 'errors' => ['file' => ['Guthaben reicht nicht.']]], 422));

    try {
        podscribe($client)->transcriptions()->rename(7, 'Neu');
        $this->fail('No exception was thrown.');
    } catch (ValidationException $exception) {
        expect($exception->getErrors())->toBe(['file' => ['Guthaben reicht nicht.']])
            ->and($exception->getFirstError('file'))->toBe('Guthaben reicht nicht.')
            ->and($exception->getFirstError('title'))->toBeNull();
    }
});

test('a rate limit says how long to wait', function () {
    $client = mockClient(json(['message' => 'Zu oft.'], 429, ['Retry-After' => '1800']));

    try {
        podscribe($client)->transcriptions()->regenerateAiContent(7);
        $this->fail('No exception was thrown.');
    } catch (RateLimitException $exception) {
        expect($exception->getRetryAfter())->toBe(1800);
    }
});

test('an error without json gets a message of its own', function () {
    $client = mockClient(new Response(502, [], '<html>Bad Gateway</html>'));

    podscribe($client)->transcriptions()->get(7);
})->throws(ServerException::class, 'The Podscribe API answered with HTTP 502 Bad Gateway.');

test('a network error becomes a transport exception', function () {
    $client = mockClient();
    $client->addException(new NetworkException('Connection refused', new Request('GET', 'https://podscribe.test')));

    podscribe($client)->transcriptions()->get(7);
})->throws(TransportException::class, 'Connection refused');

test('a success answer without json is reported', function () {
    podscribe(mockClient(new Response(200, [], 'OK')))->transcriptions()->get(7);
})->throws(UnexpectedResponseException::class);
