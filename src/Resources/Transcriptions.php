<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Resources;

use Generator;
use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Exceptions\TimeoutException;
use Podcasthosting\Podscribe\Exceptions\TranscriptionFailedException;
use Podcasthosting\Podscribe\Http\Connector;
use Podcasthosting\Podscribe\Http\MultipartFile;
use Podcasthosting\Podscribe\Models\Chapter;
use Podcasthosting\Podscribe\Models\Cue;
use Podcasthosting\Podscribe\Models\Download;
use Podcasthosting\Podscribe\Models\ExportFormat;
use Podcasthosting\Podscribe\Models\Page;
use Podcasthosting\Podscribe\Models\Transcript;
use Podcasthosting\Podscribe\Models\Transcription;
use Podcasthosting\Podscribe\Support\Data;

/**
 * Episodes, their transcripts, show notes, chapters and downloads.
 *
 * Every method that takes a transcription accepts its id or a Transcription.
 * Methods that change something need a token with write access.
 */
final class Transcriptions
{
    private Connector $connector;

    /** @var callable(int): void */
    private $sleep;

    /**
     * @param (callable(int): void)|null $sleep Waits the given seconds while polling; for tests.
     */
    public function __construct(Connector $connector, ?callable $sleep = null)
    {
        $this->connector = $connector;
        $this->sleep = $sleep ?? static function (int $seconds): void {
            sleep($seconds);
        };
    }

    /**
     * One page of transcriptions, the newest first, 15 per page.
     *
     * @param string|null $search Only those whose title or file name contains the text.
     * @param string|null $status Only those with one of the TranscriptionStatus constants.
     * @return Page<Transcription>
     */
    public function list(int $page = 1, ?string $search = null, ?string $status = null): Page
    {
        return Page::fromResponse(
            $this->connector->get('transcriptions', ['page' => max(1, $page), 'search' => $search, 'status' => $status]),
            [Transcription::class, 'fromArray']
        );
    }

    /**
     * All transcriptions, page by page as they are needed.
     *
     * @return Generator<int, Transcription>
     */
    public function all(?string $search = null, ?string $status = null): Generator
    {
        $page = 1;

        do {
            $result = $this->list($page++, $search, $status);

            foreach ($result as $transcription) {
                yield $transcription;
            }
        } while ($result->hasMorePages());
    }

    /**
     * A transcription with its show notes, title suggestions and chapters.
     *
     * @param int|Transcription $transcription
     */
    public function get($transcription): Transcription
    {
        return $this->transcription($this->connector->get($this->path($transcription)));
    }

    /**
     * Uploads an episode and starts its transcription. The balance must cover its length.
     * After the transcript the AI writes show notes, title suggestions and chapters on its own.
     *
     * @param string $path The audio or video file: MP3, WAV, M4A, MP4, WebM, OGG or FLAC.
     * @param string|null $filename The file name to show; the name of the file when null.
     */
    public function upload(string $path, ?string $filename = null): Transcription
    {
        $file = new MultipartFile($this->connector->getStreamFactory(), 'file', $path, $filename);

        return $this->transcription($this->connector->upload('transcriptions', $file));
    }

    /**
     * Polls a transcription until it is completed.
     *
     * @param int|Transcription $transcription
     * @param int $timeoutSeconds How long to wait at most.
     * @param int $intervalSeconds How long to wait between two requests.
     * @param bool $withAiContent Also wait for show notes, title suggestions and chapters.
     *
     * @throws TranscriptionFailedException When the transcription failed.
     * @throws TimeoutException When it is not done in time; it keeps running on the server.
     */
    public function waitUntilCompleted($transcription, int $timeoutSeconds = 3600, int $intervalSeconds = 10, bool $withAiContent = false): Transcription
    {
        $intervalSeconds = max(1, $intervalSeconds);
        $waited = 0;

        while (true) {
            $current = $this->get($transcription);

            if ($current->isFailed()) {
                throw new TranscriptionFailedException($current);
            }

            if ($current->isCompleted() && (! $withAiContent || $current->hasAiContent() || $current->getErrorMessage() !== null)) {
                return $current;
            }

            if ($waited >= $timeoutSeconds) {
                throw new TimeoutException(sprintf('Transcription %d was not done after %d seconds; it keeps running.', $current->getId(), $timeoutSeconds));
            }

            ($this->sleep)($intervalSeconds);
            $waited += $intervalSeconds;
        }
    }

    /**
     * Changes the title. Null or an empty title shows the file name instead.
     *
     * @param int|Transcription $transcription
     */
    public function rename($transcription, ?string $title): Transcription
    {
        return $this->transcription($this->connector->sendJson('PATCH', $this->path($transcription), ['title' => $title]));
    }

    /**
     * Uses one of the title suggestions as title.
     *
     * @param int|Transcription $transcription
     */
    public function applyTitleSuggestion($transcription, int $index): Transcription
    {
        $suggestions = $this->get($transcription)->getTitleSuggestions();

        if (! isset($suggestions[$index])) {
            throw new InvalidArgumentException(sprintf('The transcription has no title suggestion %d.', $index));
        }

        return $this->rename($transcription, $suggestions[$index]);
    }

    /**
     * Replaces the show notes. HTML beyond simple formatting, lists, links and headings is removed.
     *
     * @param int|Transcription $transcription
     */
    public function updateShownotes($transcription, string $html): Transcription
    {
        return $this->transcription($this->connector->sendJson('PATCH', $this->path($transcription), ['shownotes' => $html]));
    }

    /**
     * Deletes the transcription with its audio file, transcript, show notes and chapters.
     *
     * @param int|Transcription $transcription
     */
    public function delete($transcription): void
    {
        $this->connector->delete($this->path($transcription));
    }

    /**
     * Generates show notes, title suggestions and chapters again for a completed transcription.
     * Existing parts are kept. Possible 5 times per hour; then a RateLimitException follows.
     * Wait for the result with waitUntilCompleted() and $withAiContent = true.
     *
     * @param int|Transcription $transcription
     */
    public function regenerateAiContent($transcription): void
    {
        $this->connector->sendJson('POST', $this->path($transcription, 'ai-content'));
    }

    /**
     * The lines of the transcript with their speakers.
     *
     * @param int|Transcription $transcription
     */
    public function transcript($transcription): Transcript
    {
        return Transcript::fromArray(Data::array($this->connector->get($this->path($transcription, 'transcript')), 'data'));
    }

    /**
     * Saves a changed transcript, e.g. from Transcript::withCueText(). Exports and AI prompts
     * use the corrected text. A ConflictException means it was changed meanwhile: load it again.
     *
     * @param int|Transcription $transcription
     * @return Transcript The saved transcript with its new version.
     */
    public function saveTranscript($transcription, Transcript $transcript): Transcript
    {
        $cues = array_map(static function (Cue $cue): array {
            $edit = ['text' => $cue->getText()];

            if (! $cue->isSpeakerLocked()) {
                $edit['speaker'] = $cue->getSpeaker();
            }

            return $edit;
        }, $transcript->getCues());

        $response = $this->connector->sendJson('PUT', $this->path($transcription, 'transcript'), [
            'version' => $transcript->getVersion(),
            'cues' => $cues,
        ]);

        return Transcript::fromArray(Data::array($response, 'data'));
    }

    /**
     * Names speakers, e.g. `['SPEAKER_00' => 'Anna']`. Null or an empty name goes back to "Speaker n".
     *
     * @param int|Transcription $transcription
     * @param array<string, string|null> $names Speaker id => name.
     * @return Transcript The transcript with its new version.
     */
    public function renameSpeakers($transcription, Transcript $transcript, array $names): Transcript
    {
        if ($names === []) {
            throw new InvalidArgumentException('Give at least one speaker name.');
        }

        $response = $this->connector->sendJson('PUT', $this->path($transcription, 'speakers'), [
            'version' => $transcript->getVersion(),
            'speakers' => (object) $names,
        ]);

        return Transcript::fromArray(Data::array($response, 'data'));
    }

    /**
     * The chapters, sorted by their start.
     *
     * @param int|Transcription $transcription
     * @return list<Chapter>
     */
    public function chapters($transcription): array
    {
        return $this->chapterList($this->connector->get($this->path($transcription, 'chapters')));
    }

    /**
     * Replaces all chapters at once. An empty list deletes all chapters.
     *
     * @param int|Transcription $transcription
     * @param list<Chapter> $chapters Made with Chapter::create() or loaded with chapters().
     * @return list<Chapter>
     */
    public function replaceChapters($transcription, array $chapters): array
    {
        $payload = array_map(static function (Chapter $chapter): array {
            return $chapter->toArray();
        }, $chapters);

        return $this->chapterList($this->connector->sendJson('PUT', $this->path($transcription, 'chapters'), ['chapters' => $payload]));
    }

    /**
     * The transcript as subtitles, text or Podcasting 2.0 JSON.
     *
     * @param int|Transcription $transcription
     * @param string $format One of ExportFormat::TRANSCRIPT_FORMATS.
     */
    public function downloadTranscript($transcription, string $format = ExportFormat::TRANSCRIPT_SRT): Download
    {
        return $this->export($transcription, 'transcript', $format, ExportFormat::TRANSCRIPT_FORMATS);
    }

    /**
     * The chapters as Podlove Simple Chapters, Podcasting 2.0 JSON or text.
     *
     * @param int|Transcription $transcription
     * @param string $format One of ExportFormat::CHAPTER_FORMATS.
     */
    public function downloadChapters($transcription, string $format = ExportFormat::CHAPTERS_PSC): Download
    {
        return $this->export($transcription, 'chapters', $format, ExportFormat::CHAPTER_FORMATS);
    }

    /**
     * The show notes as HTML or text.
     *
     * @param int|Transcription $transcription
     * @param string $format One of ExportFormat::SHOWNOTES_FORMATS.
     */
    public function downloadShownotes($transcription, string $format = ExportFormat::SHOWNOTES_HTML): Download
    {
        return $this->export($transcription, 'shownotes', $format, ExportFormat::SHOWNOTES_FORMATS);
    }

    /**
     * The uploaded audio file.
     *
     * @param int|Transcription $transcription
     */
    public function downloadAudio($transcription): Download
    {
        return $this->connector->download($this->path($transcription, 'audio'));
    }

    /**
     * @param int|Transcription $transcription
     * @param list<string> $formats
     */
    private function export($transcription, string $type, string $format, array $formats): Download
    {
        if (! in_array($format, $formats, true)) {
            throw new InvalidArgumentException(sprintf('Unknown %s format "%s"; use one of: %s.', $type, $format, implode(', ', $formats)));
        }

        return $this->connector->download($this->path($transcription, 'exports/'.$type.'/'.$format));
    }

    /**
     * @param int|Transcription $transcription
     */
    private function path($transcription, ?string $suffix = null): string
    {
        $id = $transcription instanceof Transcription ? $transcription->getId() : $transcription;

        if ($id < 1) {
            throw new InvalidArgumentException('Give a transcription as positive id or as Transcription.');
        }

        return 'transcriptions/'.$id.($suffix !== null ? '/'.$suffix : '');
    }

    /**
     * @param array<mixed> $response
     */
    private function transcription(array $response): Transcription
    {
        return Transcription::fromArray(Data::array($response, 'data'));
    }

    /**
     * @param array<mixed> $response
     * @return list<Chapter>
     */
    private function chapterList(array $response): array
    {
        return array_map([Chapter::class, 'fromArray'], Data::listOfArrays($response, 'data'));
    }
}
