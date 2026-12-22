<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Support\Data;

/**
 * A Stripe checkout of a top-up.
 */
final readonly class Checkout
{
    /**
     * @param string $url Open it in a browser to pay. The balance is credited once Stripe confirms the payment.
     */
    public function __construct(public string $url)
    {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(Data::string($data, 'url'));
    }
}
