<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Support\Data;

/**
 * Prices and limits of the service.
 */
final readonly class Pricing
{
    /**
     * @param int $centsPerMinute The price per started minute in euro cents.
     * @param list<TopUpPackage> $topUpPackages
     * @param list<string> $acceptedFormats File extensions an upload may have, e.g. `mp3`.
     */
    public function __construct(
        public string $currency,
        public int $centsPerMinute,
        public array $topUpPackages,
        public int $minTopUpInCents,
        public int $maxTopUpInCents,
        public int $maxUploadSizeMb,
        public array $acceptedFormats,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            currency: Data::string($data, 'currency'),
            centsPerMinute: Data::int($data, 'cents_per_minute'),
            topUpPackages: array_map(TopUpPackage::fromArray(...), Data::listOfArrays($data, 'top_up_packages')),
            minTopUpInCents: Data::int($data, 'min_top_up_in_cents'),
            maxTopUpInCents: Data::int($data, 'max_top_up_in_cents'),
            maxUploadSizeMb: Data::int($data, 'max_upload_size_mb'),
            acceptedFormats: Data::listOfStrings($data, 'accepted_formats'),
        );
    }

    /**
     * The cost of an episode in euro cents: every started minute counts.
     */
    public function costFor(int $durationSeconds): int
    {
        return (int) ceil(max(0, $durationSeconds) / 60) * $this->centsPerMinute;
    }
}
