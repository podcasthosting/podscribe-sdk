<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Support\Data;

/**
 * One line of a transcript. Immutable: the with…() methods return a changed copy.
 */
final class Cue
{
    private ?float $start;

    private ?float $end;

    private ?string $speaker;

    private string $text;

    private bool $speakerLocked;

    private function __construct(?float $start, ?float $end, ?string $speaker, string $text, bool $speakerLocked)
    {
        $this->start = $start;
        $this->end = $end;
        $this->speaker = $speaker;
        $this->text = $text;
        $this->speakerLocked = $speakerLocked;
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            Data::nullableFloat($data, 'start'),
            Data::nullableFloat($data, 'end'),
            Data::nullableString($data, 'speaker'),
            Data::string($data, 'text'),
            Data::bool($data, 'speakerLocked')
        );
    }

    /**
     * Start in seconds.
     */
    public function getStart(): ?float
    {
        return $this->start;
    }

    /**
     * End in seconds.
     */
    public function getEnd(): ?float
    {
        return $this->end;
    }

    /**
     * The speaker id, e.g. `SPEAKER_00`; the name is in Transcript::getSpeakers().
     */
    public function getSpeaker(): ?string
    {
        return $this->speaker;
    }

    public function getText(): string
    {
        return $this->text;
    }

    /**
     * A line with several voices; its speaker cannot be changed.
     */
    public function isSpeakerLocked(): bool
    {
        return $this->speakerLocked;
    }

    /**
     * The line with another text. An empty text removes the line when saved.
     */
    public function withText(string $text): self
    {
        $cue = clone $this;
        $cue->text = $text;

        return $cue;
    }

    /**
     * The line with another speaker id from Transcript::getSpeakers().
     */
    public function withSpeaker(?string $speaker): self
    {
        $cue = clone $this;
        $cue->speaker = $speaker;

        return $cue;
    }
}
