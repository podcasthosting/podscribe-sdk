<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Support\Data;

/**
 * The lines of a transcript with their speakers. Immutable: change lines with
 * withCue()/withCueText() and save the result with Transcriptions::saveTranscript().
 */
final class Transcript
{
    private string $version;

    /** @var array<string, string> */
    private array $speakers;

    /** @var list<Cue> */
    private array $cues;

    /**
     * @param array<string, string> $speakers
     * @param list<Cue> $cues
     */
    private function __construct(string $version, array $speakers, array $cues)
    {
        $this->version = $version;
        $this->speakers = $speakers;
        $this->cues = $cues;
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
            Data::string($data, 'version'),
            $speakers,
            array_map([Cue::class, 'fromArray'], Data::listOfArrays($data, 'cues'))
        );
    }

    /**
     * The version the transcript was loaded at. A save based on an older version fails with a ConflictException.
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * Speaker id => display name, in the order of first appearance.
     *
     * @return array<string, string>
     */
    public function getSpeakers(): array
    {
        return $this->speakers;
    }

    /**
     * The display name of a speaker id, or null for an unknown one.
     */
    public function getSpeakerName(?string $speakerId): ?string
    {
        return $speakerId !== null ? ($this->speakers[$speakerId] ?? null) : null;
    }

    /**
     * @return list<Cue>
     */
    public function getCues(): array
    {
        return $this->cues;
    }

    public function getCue(int $index): Cue
    {
        if (! isset($this->cues[$index])) {
            throw new InvalidArgumentException(sprintf('The transcript has no line %d.', $index));
        }

        return $this->cues[$index];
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
        $this->getCue($index);

        $cues = $this->cues;
        $cues[$index] = $cue;

        $transcript = clone $this;
        $transcript->cues = array_values($cues);

        return $transcript;
    }

    /**
     * The transcript with the text of one line changed. An empty text removes the line when saved.
     */
    public function withCueText(int $index, string $text): self
    {
        return $this->withCue($index, $this->getCue($index)->withText($text));
    }

    /**
     * The transcript as running text, with the speaker names in front of their lines.
     */
    public function toText(): string
    {
        $lines = [];

        foreach ($this->cues as $cue) {
            $name = $this->getSpeakerName($cue->getSpeaker());
            $lines[] = $name !== null ? $name.': '.$cue->getText() : $cue->getText();
        }

        return implode("\n", $lines);
    }
}
