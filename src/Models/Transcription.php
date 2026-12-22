<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use DateTimeImmutable;
use Podcasthosting\Podscribe\Support\Data;

/**
 * An uploaded episode with its show notes, title suggestions and chapters.
 */
final class Transcription
{
    private int $id;

    private ?string $title;

    private string $originalFilename;

    private string $status;

    private ?string $language;

    private ?int $durationSeconds;

    private ?int $chargedCentsPerMinute;

    private ?string $errorMessage;

    private ?string $shownotes;

    /** @var list<string> */
    private array $titleSuggestions;

    /** @var list<Chapter>|null */
    private ?array $chapters;

    private ?DateTimeImmutable $transcribedAt;

    private ?DateTimeImmutable $createdAt;

    private ?DateTimeImmutable $updatedAt;

    private function __construct()
    {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $transcription = new self();
        $transcription->id = Data::int($data, 'id');
        $transcription->title = Data::nullableString($data, 'title');
        $transcription->originalFilename = Data::string($data, 'original_filename');
        $transcription->status = Data::string($data, 'status');
        $transcription->language = Data::nullableString($data, 'language');
        $transcription->durationSeconds = Data::nullableInt($data, 'duration_seconds');
        $transcription->chargedCentsPerMinute = Data::nullableInt($data, 'charged_cents_per_minute');
        $transcription->errorMessage = Data::nullableString($data, 'error_message');
        $transcription->shownotes = Data::nullableString($data, 'shownotes');
        $transcription->titleSuggestions = isset($data['title_suggestions']) ? Data::listOfStrings($data, 'title_suggestions') : [];
        $transcription->chapters = isset($data['chapters'])
            ? array_map([Chapter::class, 'fromArray'], Data::listOfArrays($data, 'chapters'))
            : null;
        $transcription->transcribedAt = Data::nullableDate($data, 'transcribed_at');
        $transcription->createdAt = Data::nullableDate($data, 'created_at');
        $transcription->updatedAt = Data::nullableDate($data, 'updated_at');

        return $transcription;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    /**
     * The title, or the file name when there is none.
     */
    public function getDisplayTitle(): string
    {
        return $this->title !== null && $this->title !== '' ? $this->title : $this->originalFilename;
    }

    public function getOriginalFilename(): string
    {
        return $this->originalFilename;
    }

    /**
     * One of the TranscriptionStatus constants.
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === TranscriptionStatus::PENDING;
    }

    public function isProcessing(): bool
    {
        return $this->status === TranscriptionStatus::PROCESSING;
    }

    public function isCompleted(): bool
    {
        return $this->status === TranscriptionStatus::COMPLETED;
    }

    public function isFailed(): bool
    {
        return $this->status === TranscriptionStatus::FAILED;
    }

    /**
     * Whether the transcription is done, successfully or not.
     */
    public function isFinished(): bool
    {
        return $this->isCompleted() || $this->isFailed();
    }

    /**
     * The detected language, e.g. `de`; null until the transcript is done.
     */
    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function getDurationSeconds(): ?int
    {
        return $this->durationSeconds;
    }

    /**
     * The price per minute in euro cents this transcription was charged at.
     */
    public function getChargedCentsPerMinute(): ?int
    {
        return $this->chargedCentsPerMinute;
    }

    /**
     * Why the transcription or the AI content failed.
     */
    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    /**
     * The show notes as HTML, ready for the description of an RSS feed.
     */
    public function getShownotes(): ?string
    {
        return $this->shownotes;
    }

    /**
     * @return list<string>
     */
    public function getTitleSuggestions(): array
    {
        return $this->titleSuggestions;
    }

    /**
     * The chapters; null in lists, where the API leaves them out. Load them with
     * Transcriptions::get() or Transcriptions::chapters().
     *
     * @return list<Chapter>|null
     */
    public function getChapters(): ?array
    {
        return $this->chapters;
    }

    /**
     * Whether the AI has written show notes, title suggestions and chapters.
     */
    public function hasAiContent(): bool
    {
        return $this->shownotes !== null && $this->titleSuggestions !== [] && $this->chapters !== null && $this->chapters !== [];
    }

    public function getTranscribedAt(): ?DateTimeImmutable
    {
        return $this->transcribedAt;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
