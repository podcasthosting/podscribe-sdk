<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Resources;

use Generator;
use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Http\Connector;
use Podcasthosting\Podscribe\Models\Checkout;
use Podcasthosting\Podscribe\Models\CreditTransaction;
use Podcasthosting\Podscribe\Models\Page;
use Podcasthosting\Podscribe\Models\Pricing;
use Podcasthosting\Podscribe\Support\Data;

/**
 * Prices, bookings and top-ups of the balance.
 */
final class Billing
{
    private Connector $connector;

    public function __construct(Connector $connector)
    {
        $this->connector = $connector;
    }

    /**
     * The price per minute, the top-up packages and the upload limits.
     */
    public function pricing(): Pricing
    {
        return Pricing::fromArray(Data::array($this->connector->get('pricing'), 'data'));
    }

    /**
     * One page of bookings, the newest first, 20 per page.
     *
     * @return Page<CreditTransaction>
     */
    public function transactions(int $page = 1): Page
    {
        return Page::fromResponse(
            $this->connector->get('credit-transactions', ['page' => max(1, $page)]),
            [CreditTransaction::class, 'fromArray']
        );
    }

    /**
     * All bookings, page by page as they are needed.
     *
     * @return Generator<int, CreditTransaction>
     */
    public function allTransactions(): Generator
    {
        $page = 1;

        do {
            $result = $this->transactions($page++);

            foreach ($result as $transaction) {
                yield $transaction;
            }
        } while ($result->hasMorePages());
    }

    /**
     * Starts a top-up. Open the URL of the result in a browser to pay; the balance is credited
     * once Stripe confirms the payment. Needs a token with write access.
     *
     * @param int $amountInCents Whole euros from 1 to 500 €, e.g. 2500 for 25 €.
     */
    public function checkout(int $amountInCents): Checkout
    {
        if ($amountInCents < 100 || $amountInCents % 100 !== 0) {
            throw new InvalidArgumentException('A top-up must be a whole euro amount of at least 1 €, e.g. 2500 for 25 €.');
        }

        return Checkout::fromArray(Data::array($this->connector->sendJson('POST', 'checkouts', ['amount_in_cents' => $amountInCents]), 'data'));
    }
}
