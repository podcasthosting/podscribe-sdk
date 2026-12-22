<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Countable;
use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Support\Data;

/**
 * The lines of a transcript with their speakers. Immutable: change lines with
 * withCue()/withCueText() and save the result with Transcriptions::saveTranscript().
 */
final readonly class Transcript implements Countable
{
    /**
     * @param string $version The version it was loaded at; a save based on an older one fails with a ConflictException.
     * @param array<string, string> $speakers Speaker id => display name, in the order of first appearance.
     * @param list<Cue> $cues
     */
    public function __construct(
        public string $version,
        public array $speakers,
        public array $cues,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $speakers = [];

        foreach (Data::array($data, 'speakers') as $id => $name) {
            $speakers[(string) $id] = is_string($name) ? $name : (string) $id;
        }

        return new self(
            version: Data::string($data, 'version'),
            speakers: $speakers,
            cues: array_map(Cue::fromArray(...), Data::listOfArrays($data, 'cues')),
        );
    }

    /**
     * The display name of a speaker id, or null for an unknown one.
     */
    public function speakerName(?string $speakerId): ?string
    {
        return $speakerId !== null ? ($this->speakers[$speakerId] ?? null) : null;
    }

    public function cue(int $index): Cue
    {
        return $this->cues[$index] ?? throw new InvalidArgumentException(sprintf('The transcript has no line %d.', $index));
    }

    public function count(): int
    {
        return count($this->cues);
    }

    /**
     * The transcript with one line replaced.
     */
    public function withCue(int $index, Cue $cue): self
    {
        $this->cue($index);

        $cues = $this->cues;
        $cues[$index] = $cue;

        return new self($this->version, $this->speakers, array_values($cues));
    }

    /**
     * The transcript with the text of one line changed. An empty text removes the line when saved.
     */
    public function withCueText(int $index, string $text): self
    {
        return $this->withCue($index, $this->cue($index)->withText($text));
    }

    /**
     * The transcript as running text, with the speaker names in front of their lines.
     */
    public function toText(): string
    {
        return implode("\n", array_map(function (Cue $cue): string {
            $name = $this->speakerName($cue->speaker);

            return $name !== null ? $name.': '.$cue->text : $cue->text;
        }, $this->cues));
    }
}
