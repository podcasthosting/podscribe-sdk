<?php

declare(strict_types=1);

use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Models\CreditTransaction;

test('the pricing is read with its packages', function () {
    $client = mockClient(json(['data' => [
        'currency' => 'EUR', 'cents_per_minute' => 5,
        'top_up_packages' => [['amount_in_cents' => 500, 'minutes' => 100]],
        'min_top_up_in_cents' => 100, 'max_top_up_in_cents' => 50000,
        'max_upload_size_mb' => 1024, 'accepted_formats' => ['mp3', 'wav'],
    ]]));

    $pricing = podscribe($client)->billing()->pricing();

    expect($pricing->getCentsPerMinute())->toBe(5)
        ->and($pricing->getTopUpPackages()[0]->getMinutes())->toBe(100)
        ->and($pricing->getAcceptedFormats())->toBe(['mp3', 'wav']);
});

test('the bookings are read', function () {
    $client = mockClient(json(page([['id' => 1, 'type' => 'purchase', 'amount' => 2500, 'balance_after' => 2500, 'description' => 'Aufladung', 'transcription_id' => null, 'created_at' => '2026-12-21T09:00:00Z']])));

    $page = podscribe($client)->billing()->transactions();

    expect($page->getItems()[0]->getType())->toBe(CreditTransaction::TYPE_PURCHASE)
        ->and($page->getItems()[0]->getAmount())->toBe(2500);
});

test('a checkout returns the stripe url', function () {
    $client = mockClient(json(['data' => ['url' => 'https://checkout.stripe.com/c/cs_123']], 201));

    $checkout = podscribe($client)->billing()->checkout(2500);

    expect($checkout->getUrl())->toBe('https://checkout.stripe.com/c/cs_123')
        ->and(requestJson($client->getLastRequest()))->toBe(['amount_in_cents' => 2500]);
});

test('a top-up that is no whole euro amount is refused before any request', function (int $amountInCents) {
    $client = mockClient();

    try {
        podscribe($client)->billing()->checkout($amountInCents);
    } finally {
        expect($client->getRequests())->toBe([]);
    }
})->with([1050, 0])->throws(InvalidArgumentException::class);
