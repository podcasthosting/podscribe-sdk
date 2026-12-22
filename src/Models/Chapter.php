<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Support\Data;

/**
 * A chapter mark of an episode.
 */
final readonly class Chapter
{
    /**
     * @param int $startTime Start in seconds from the beginning of the episode.
     * @param int|null $id Null for a chapter that is not saved yet.
     */
    public function __construct(
        public int $startTime,
        public string $title,
        public ?string $summary = null,
        public ?int $id = null,
    ) {
        if ($startTime < 0) {
            throw new InvalidArgumentException('The start of a chapter cannot be negative.');
        }

        if (trim($title) === '') {
            throw new InvalidArgumentException('A chapter needs a title.');
        }
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            startTime: Data::int($data, 'start_time'),
            title: Data::string($data, 'title'),
            summary: Data::nullableString($data, 'summary'),
            id: Data::nullableInt($data, 'id'),
        );
    }

    /**
     * Start as HH:MM:SS.
     */
    public function formattedStartTime(): string
    {
        return sprintf('%02d:%02d:%02d', intdiv($this->startTime, 3600), intdiv($this->startTime % 3600, 60), $this->startTime % 60);
    }

    /**
     * @return array{start_time: int, title: string, summary: string|null}
     */
    public function toArray(): array
    {
        return ['start_time' => $this->startTime, 'title' => $this->title, 'summary' => $this->summary];
    }
}
