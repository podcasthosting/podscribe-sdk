<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use DateTimeImmutable;
use Podcasthosting\Podscribe\Support\Data;

/**
 * The account the token belongs to.
 */
final class User
{
    private int $id;

    private string $name;

    private string $email;

    private ?string $locale;

    private int $creditBalance;

    private bool $admin;

    private ?DateTimeImmutable $emailVerifiedAt;

    private ?DateTimeImmutable $createdAt;

    private function __construct()
    {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $user = new self();
        $user->id = Data::int($data, 'id');
        $user->name = Data::string($data, 'name');
        $user->email = Data::string($data, 'email');
        $user->locale = Data::nullableString($data, 'locale');
        $user->creditBalance = Data::int($data, 'credit_balance');
        $user->admin = Data::bool($data, 'is_admin');
        $user->emailVerifiedAt = Data::nullableDate($data, 'email_verified_at');
        $user->createdAt = Data::nullableDate($data, 'created_at');

        return $user;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Language of the messages of the API: `de` or `en`.
     */
    public function getLocale(): ?string
    {
        return $this->locale;
    }

    /**
     * The balance in euro cents.
     */
    public function getCreditBalance(): int
    {
        return $this->creditBalance;
    }

    /**
     * Admins transcribe without being charged.
     */
    public function isAdmin(): bool
    {
        return $this->admin;
    }

    public function getEmailVerifiedAt(): ?DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }
}
