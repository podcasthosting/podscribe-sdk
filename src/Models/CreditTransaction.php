<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use DateTimeImmutable;
use Podcasthosting\Podscribe\Support\Data;

/**
 * A booking on the balance: a top-up, a charge, a refund or a chargeback.
 */
final class CreditTransaction
{
    public const TYPE_PURCHASE = 'purchase';

    public const TYPE_USAGE = 'usage';

    public const TYPE_REFUND = 'refund';

    public const TYPE_BONUS = 'bonus';

    public const TYPE_CHARGEBACK = 'chargeback';

    public const TYPE_CHARGEBACK_REVERSAL = 'chargeback_reversal';

    public const TYPE_PAYMENT_REFUND = 'payment_refund';

    public const TYPE_PAYMENT_REFUND_REVERSAL = 'payment_refund_reversal';

    private int $id;

    private string $type;

    private int $amount;

    private int $balanceAfter;

    private ?string $description;

    private ?int $transcriptionId;

    private ?DateTimeImmutable $createdAt;

    private function __construct()
    {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $transaction = new self();
        $transaction->id = Data::int($data, 'id');
        $transaction->type = Data::string($data, 'type');
        $transaction->amount = Data::int($data, 'amount');
        $transaction->balanceAfter = Data::int($data, 'balance_after');
        $transaction->description = Data::nullableString($data, 'description');
        $transaction->transcriptionId = Data::nullableInt($data, 'transcription_id');
        $transaction->createdAt = Data::nullableDate($data, 'created_at');

        return $transaction;
    }

    public function getId(): int
    {
        return $this->id;
    }

    /**
     * One of the TYPE_ constants.
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * Change of the balance in euro cents: positive for credits, negative for charges.
     */
    public function getAmount(): int
    {
        return $this->amount;
    }

    /**
     * The balance in euro cents after this booking.
     */
    public function getBalanceAfter(): int
    {
        return $this->balanceAfter;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getTranscriptionId(): ?int
    {
        return $this->transcriptionId;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }
}
