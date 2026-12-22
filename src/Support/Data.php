<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Support;

use DateTimeImmutable;
use Exception;
use Podcasthosting\Podscribe\Exceptions\UnexpectedResponseException;

/**
 * Reads typed values from decoded API responses.
 *
 * @internal
 */
final class Data
{
    /**
     * @param array<mixed> $data
     */
    public static function int(array $data, string $key): int
    {
        $value = $data[$key] ?? null;

        if (! is_int($value)) {
            throw self::unexpected($key, 'an integer');
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     */
    public static function nullableInt(array $data, string $key): ?int
    {
        return isset($data[$key]) ? self::int($data, $key) : null;
    }

    /**
     * @param array<mixed> $data
     */
    public static function nullableFloat(array $data, string $key): ?float
    {
        $value = $data[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_int($value) && ! is_float($value)) {
            throw self::unexpected($key, 'a number');
        }

        return (float) $value;
    }

    /**
     * @param array<mixed> $data
     */
    public static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value)) {
            throw self::unexpected($key, 'a string');
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     */
    public static function nullableString(array $data, string $key): ?string
    {
        return isset($data[$key]) ? self::string($data, $key) : null;
    }

    /**
     * @param array<mixed> $data
     */
    public static function bool(array $data, string $key): bool
    {
        return isset($data[$key]) && $data[$key] === true;
    }

    /**
     * @param array<mixed> $data
     */
    public static function nullableDate(array $data, string $key): ?DateTimeImmutable
    {
        $value = self::nullableString($data, $key);

        if ($value === null) {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Exception $exception) {
            throw self::unexpected($key, 'a date');
        }
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    public static function array(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        if (! is_array($value)) {
            throw self::unexpected($key, 'an array');
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>|null
     */
    public static function nullableArray(array $data, string $key): ?array
    {
        return isset($data[$key]) ? self::array($data, $key) : null;
    }

    /**
     * A list of objects, e.g. the `data` of a collection.
     *
     * @param array<mixed> $data
     * @return list<array<mixed>>
     */
    public static function listOfArrays(array $data, string $key): array
    {
        $items = [];

        foreach (self::array($data, $key) as $item) {
            if (! is_array($item)) {
                throw self::unexpected($key, 'a list of objects');
            }

            $items[] = $item;
        }

        return $items;
    }

    /**
     * @param array<mixed> $data
     * @return list<string>
     */
    public static function listOfStrings(array $data, string $key): array
    {
        $items = [];

        foreach (self::array($data, $key) as $item) {
            if (! is_string($item)) {
                throw self::unexpected($key, 'a list of strings');
            }

            $items[] = $item;
        }

        return $items;
    }

    /**
     * @template T of \BackedEnum
     * @param array<mixed> $data
     * @param class-string<T> $enum
     * @return T
     */
    public static function enum(array $data, string $key, string $enum): \BackedEnum
    {
        $case = $enum::tryFrom(self::string($data, $key));

        if ($case === null) {
            throw self::unexpected($key, 'one of the values of '.$enum);
        }

        return $case;
    }

    private static function unexpected(string $key, string $expected): UnexpectedResponseException
    {
        return new UnexpectedResponseException(sprintf('The field "%s" of the API response is not %s.', $key, $expected));
    }
}
