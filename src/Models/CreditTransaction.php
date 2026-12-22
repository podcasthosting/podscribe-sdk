<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use DateTimeImmutable;
use Podcasthosting\Podscribe\Support\Data;

/**
 * A booking on the balance: a top-up, a charge, a refund or a chargeback.
 */
final readonly class CreditTransaction
{
    /**
     * @param int $amount Change of the balance in euro cents: positive for credits, negative for charges.
     * @param int $balanceAfter The balance in euro cents after this booking.
     */
    public function __construct(
        public int $id,
        public CreditTransactionType $type,
        public int $amount,
        public int $balanceAfter,
        public ?string $description,
        public ?int $transcriptionId,
        public ?DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Data::int($data, 'id'),
            type: Data::enum($data, 'type', CreditTransactionType::class),
            amount: Data::int($data, 'amount'),
            balanceAfter: Data::int($data, 'balance_after'),
            description: Data::nullableString($data, 'description'),
            transcriptionId: Data::nullableInt($data, 'transcription_id'),
            createdAt: Data::nullableDate($data, 'created_at'),
        );
    }
}
