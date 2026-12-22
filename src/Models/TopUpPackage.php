<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Support\Data;

/**
 * A suggested top-up amount.
 */
final readonly class TopUpPackage
{
    /**
     * @param int $minutes The minutes of audio the amount pays for.
     */
    public function __construct(
        public int $amountInCents,
        public int $minutes,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(Data::int($data, 'amount_in_cents'), Data::int($data, 'minutes'));
    }
}
