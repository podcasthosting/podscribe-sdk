<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Support\Data;

/**
 * A chapter mark of an episode.
 */
final class Chapter
{
    private ?int $id = null;

    private int $startTime;

    private string $title;

    private ?string $summary;

    private function __construct(int $startTime, string $title, ?string $summary)
    {
        if ($startTime < 0) {
            throw new InvalidArgumentException('The start of a chapter cannot be negative.');
        }

        if (trim($title) === '') {
            throw new InvalidArgumentException('A chapter needs a title.');
        }

        $this->startTime = $startTime;
        $this->title = $title;
        $this->summary = $summary;
    }

    /**
     * A new chapter for Transcriptions::replaceChapters().
     *
     * @param int $startTime Start in seconds from the beginning of the episode.
     */
    public static function create(int $startTime, string $title, ?string $summary = null): self
    {
        return new self($startTime, $title, $summary);
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $chapter = new self(Data::int($data, 'start_time'), Data::string($data, 'title'), Data::nullableString($data, 'summary'));
        $chapter->id = Data::nullableInt($data, 'id');

        return $chapter;
    }

    /**
     * Null for a chapter that is not saved yet.
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Start in seconds from the beginning of the episode.
     */
    public function getStartTime(): int
    {
        return $this->startTime;
    }

    /**
     * Start as HH:MM:SS.
     */
    public function getFormattedStartTime(): string
    {
        return sprintf('%02d:%02d:%02d', intdiv($this->startTime, 3600), intdiv($this->startTime % 3600, 60), $this->startTime % 60);
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    /**
     * @return array{start_time: int, title: string, summary: string|null}
     */
    public function toArray(): array
    {
        return ['start_time' => $this->startTime, 'title' => $this->title, 'summary' => $this->summary];
    }
}
