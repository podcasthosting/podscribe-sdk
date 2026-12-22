<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Support\Data;

/**
 * A suggested top-up amount.
 */
final class TopUpPackage
{
    private int $amountInCents;

    private int $minutes;

    private function __construct(int $amountInCents, int $minutes)
    {
        $this->amountInCents = $amountInCents;
        $this->minutes = $minutes;
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(Data::int($data, 'amount_in_cents'), Data::int($data, 'minutes'));
    }

    public function getAmountInCents(): int
    {
        return $this->amountInCents;
    }

    /**
     * The minutes of audio the amount pays for.
     */
    public function getMinutes(): int
    {
        return $this->minutes;
    }
}
