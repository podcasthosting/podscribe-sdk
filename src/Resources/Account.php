<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Resources;

use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Http\Connector;
use Podcasthosting\Podscribe\Models\User;
use Podcasthosting\Podscribe\Support\Data;

/**
 * The account the token belongs to.
 */
final class Account
{
    private Connector $connector;

    public function __construct(Connector $connector)
    {
        $this->connector = $connector;
    }

    /**
     * The account with its balance.
     */
    public function get(): User
    {
        return User::fromArray(Data::array($this->connector->get('me'), 'data'));
    }

    /**
     * Changes the name or the language (`de`, `en`) of the account. Needs a token with write access.
     * The email address can only be changed in the web app.
     */
    public function update(?string $name = null, ?string $locale = null): User
    {
        $attributes = array_filter(['name' => $name, 'locale' => $locale], static function (?string $value): bool {
            return $value !== null;
        });

        if ($attributes === []) {
            throw new InvalidArgumentException('Give a name or a locale to change.');
        }

        return User::fromArray(Data::array($this->connector->sendJson('PATCH', 'me', $attributes), 'data'));
    }
}
