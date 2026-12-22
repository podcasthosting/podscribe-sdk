<?php

declare(strict_types=1);

use Podcasthosting\Podscribe\Podscribe;

test('every request carries the token and asks for json', function () {
    $client = mockClient(json(['data' => ['id' => 1, 'name' => 'Anna', 'email' => 'anna@example.com', 'locale' => 'de', 'credit_balance' => 1234, 'is_admin' => false]]));

    $user = podscribe($client, 'https://podscribe.test/api/v1/')->account()->get();

    $request = $client->getLastRequest();
    expect($user->getCreditBalance())->toBe(1234)
        ->and((string) $request->getUri())->toBe('https://podscribe.test/api/v1/me')
        ->and($request->getHeaderLine('Authorization'))->toBe('Bearer 1|secret')
        ->and($request->getHeaderLine('Accept'))->toBe('application/json')
        ->and($request->getHeaderLine('User-Agent'))->toStartWith('podscribe-php-sdk/'.Podscribe::VERSION);
});

test('the account can be renamed', function () {
    $client = mockClient(json(['data' => ['id' => 1, 'name' => 'Berta', 'email' => 'anna@example.com', 'locale' => 'en', 'credit_balance' => 0, 'is_admin' => false]]));

    $user = podscribe($client)->account()->update('Berta', 'en');

    expect($user->getName())->toBe('Berta')
        ->and($client->getLastRequest()->getMethod())->toBe('PATCH')
        ->and(requestJson($client->getLastRequest()))->toBe(['name' => 'Berta', 'locale' => 'en']);
});
