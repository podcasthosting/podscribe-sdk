<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use DateTimeImmutable;
use Podcasthosting\Podscribe\Support\Data;

/**
 * An uploaded episode with its show notes, title suggestions and chapters.
 */
final readonly class Transcription
{
    /**
     * @param string|null $language The detected language, e.g. `de`; null until the transcript is done.
     * @param int|null $chargedCentsPerMinute The price per minute in euro cents it was charged at.
     * @param string|null $errorMessage Why the transcription or the AI content failed.
     * @param string|null $shownotes The show notes as HTML, ready for the description of an RSS feed.
     * @param list<string> $titleSuggestions
     * @param list<Chapter>|null $chapters Null in lists, where the API leaves them out.
     */
    public function __construct(
        public int $id,
        public ?string $title,
        public string $originalFilename,
        public TranscriptionStatus $status,
        public ?string $language,
        public ?int $durationSeconds,
        public ?int $chargedCentsPerMinute,
        public ?string $errorMessage,
        public ?string $shownotes,
        public array $titleSuggestions,
        public ?array $chapters,
        public ?DateTimeImmutable $transcribedAt,
        public ?DateTimeImmutable $createdAt,
        public ?DateTimeImmutable $updatedAt,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: Data::int($data, 'id'),
            title: Data::nullableString($data, 'title'),
            originalFilename: Data::string($data, 'original_filename'),
            status: Data::enum($data, 'status', TranscriptionStatus::class),
            language: Data::nullableString($data, 'language'),
            durationSeconds: Data::nullableInt($data, 'duration_seconds'),
            chargedCentsPerMinute: Data::nullableInt($data, 'charged_cents_per_minute'),
            errorMessage: Data::nullableString($data, 'error_message'),
            shownotes: Data::nullableString($data, 'shownotes'),
            titleSuggestions: isset($data['title_suggestions']) ? Data::listOfStrings($data, 'title_suggestions') : [],
            chapters: isset($data['chapters']) ? array_map(Chapter::fromArray(...), Data::listOfArrays($data, 'chapters')) : null,
            transcribedAt: Data::nullableDate($data, 'transcribed_at'),
            createdAt: Data::nullableDate($data, 'created_at'),
            updatedAt: Data::nullableDate($data, 'updated_at'),
        );
    }

    /**
     * The title, or the file name when there is none.
     */
    public function displayTitle(): string
    {
        return $this->title !== null && $this->title !== '' ? $this->title : $this->originalFilename;
    }

    public function isCompleted(): bool
    {
        return $this->status === TranscriptionStatus::Completed;
    }

    public function isFailed(): bool
    {
        return $this->status === TranscriptionStatus::Failed;
    }

    /**
     * Whether the transcription is done, successfully or not.
     */
    public function isFinished(): bool
    {
        return $this->status->isFinished();
    }

    /**
     * Whether the AI has written show notes, title suggestions and chapters.
     */
    public function hasAiContent(): bool
    {
        return $this->shownotes !== null && $this->titleSuggestions !== [] && $this->chapters !== null && $this->chapters !== [];
    }
}
