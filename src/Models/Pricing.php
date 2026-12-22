<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Support\Data;

/**
 * Prices and limits of the service.
 */
final class Pricing
{
    private string $currency;

    private int $centsPerMinute;

    /** @var list<TopUpPackage> */
    private array $topUpPackages;

    private int $minTopUpInCents;

    private int $maxTopUpInCents;

    private int $maxUploadSizeMb;

    /** @var list<string> */
    private array $acceptedFormats;

    private function __construct()
    {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $pricing = new self();
        $pricing->currency = Data::string($data, 'currency');
        $pricing->centsPerMinute = Data::int($data, 'cents_per_minute');
        $pricing->topUpPackages = array_map([TopUpPackage::class, 'fromArray'], Data::listOfArrays($data, 'top_up_packages'));
        $pricing->minTopUpInCents = Data::int($data, 'min_top_up_in_cents');
        $pricing->maxTopUpInCents = Data::int($data, 'max_top_up_in_cents');
        $pricing->maxUploadSizeMb = Data::int($data, 'max_upload_size_mb');
        $pricing->acceptedFormats = Data::listOfStrings($data, 'accepted_formats');

        return $pricing;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * The price per started minute in euro cents.
     */
    public function getCentsPerMinute(): int
    {
        return $this->centsPerMinute;
    }

    /**
     * The cost of an episode in euro cents: every started minute counts.
     */
    public function costFor(int $durationSeconds): int
    {
        return (int) ceil(max(0, $durationSeconds) / 60) * $this->centsPerMinute;
    }

    /**
     * @return list<TopUpPackage>
     */
    public function getTopUpPackages(): array
    {
        return $this->topUpPackages;
    }

    public function getMinTopUpInCents(): int
    {
        return $this->minTopUpInCents;
    }

    public function getMaxTopUpInCents(): int
    {
        return $this->maxTopUpInCents;
    }

    public function getMaxUploadSizeMb(): int
    {
        return $this->maxUploadSizeMb;
    }

    /**
     * File extensions an upload may have, e.g. `mp3`.
     *
     * @return list<string>
     */
    public function getAcceptedFormats(): array
    {
        return $this->acceptedFormats;
    }
}
