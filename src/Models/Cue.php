<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Support\Data;

/**
 * One line of a transcript. Immutable: the with…() methods return a changed copy.
 */
final readonly class Cue
{
    /**
     * @param float|null $start Start in seconds.
     * @param float|null $end End in seconds.
     * @param string|null $speaker The speaker id, e.g. `SPEAKER_00`; the name is in Transcript::$speakers.
     * @param bool $speakerLocked A line with several voices; its speaker cannot be changed.
     */
    public function __construct(
        public ?float $start,
        public ?float $end,
        public ?string $speaker,
        public string $text,
        public bool $speakerLocked = false,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            start: Data::nullableFloat($data, 'start'),
            end: Data::nullableFloat($data, 'end'),
            speaker: Data::nullableString($data, 'speaker'),
            text: Data::string($data, 'text'),
            speakerLocked: Data::bool($data, 'speakerLocked'),
        );
    }

    /**
     * The line with another text. An empty text removes the line when saved.
     */
    public function withText(string $text): self
    {
        return new self($this->start, $this->end, $this->speaker, $text, $this->speakerLocked);
    }

    /**
     * The line with another speaker id from Transcript::$speakers.
     */
    public function withSpeaker(?string $speaker): self
    {
        return new self($this->start, $this->end, $speaker, $this->text, $this->speakerLocked);
    }
}
