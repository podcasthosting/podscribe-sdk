<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use DateTimeImmutable;
use Podcasthosting\Podscribe\Support\Data;

/**
 * The account the token belongs to.
 */
final readonly class User
{
    /**
     * @param string|null $locale Language of the messages of the API: `de` or `en`.
     * @param int $creditBalance The balance in euro cents.
     * @param bool $isAdmin Admins transcribe without being charged.
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $locale,
        public int $creditBalance,
        public bool $isAdmin,
        public ?DateTimeImmutable $emailVerifiedAt,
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
            name: Data::string($data, 'name'),
            email: Data::string($data, 'email'),
            locale: Data::nullableString($data, 'locale'),
            creditBalance: Data::int($data, 'credit_balance'),
            isAdmin: Data::bool($data, 'is_admin'),
            emailVerifiedAt: Data::nullableDate($data, 'email_verified_at'),
            createdAt: Data::nullableDate($data, 'created_at'),
        );
    }
}
