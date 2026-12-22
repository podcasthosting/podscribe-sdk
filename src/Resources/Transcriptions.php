<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Resources;

use Closure;
use Generator;
use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Exceptions\TimeoutException;
use Podcasthosting\Podscribe\Exceptions\TranscriptionFailedException;
use Podcasthosting\Podscribe\Http\Connector;
use Podcasthosting\Podscribe\Http\MultipartFile;
use Podcasthosting\Podscribe\Models\Chapter;
use Podcasthosting\Podscribe\Models\ChapterFormat;
use Podcasthosting\Podscribe\Models\Cue;
use Podcasthosting\Podscribe\Models\Download;
use Podcasthosting\Podscribe\Models\Page;
use Podcasthosting\Podscribe\Models\ShownotesFormat;
use Podcasthosting\Podscribe\Models\Transcript;
use Podcasthosting\Podscribe\Models\TranscriptFormat;
use Podcasthosting\Podscribe\Models\Transcription;
use Podcasthosting\Podscribe\Models\TranscriptionStatus;
use Podcasthosting\Podscribe\Support\Data;

/**
 * Episodes, their transcripts, show notes, chapters and downloads.
 *
 * Every method that takes a transcription accepts its id or a Transcription.
 * Methods that change something need a token with write access.
 */
final readonly class Transcriptions
{
    /** @var Closure(int): void */
    private Closure $sleep;

    /**
     * @param (Closure(int): void)|null $sleep Waits the given seconds while polling; for tests.
     */
    public function __construct(private Connector $connector, ?Closure $sleep = null)
    {
        $this->sleep = $sleep ?? static function (int $seconds): void {
            sleep($seconds);
        };
    }

    /**
     * One page of transcriptions, the newest first, 15 per page.
     *
     * @param string|null $search Only those whose title or file name contains the text.
     * @return Page<Transcription>
     */
    public function list(int $page = 1, ?string $search = null, ?TranscriptionStatus $status = null): Page
    {
        return Page::fromResponse(
            $this->connector->get('transcriptions', ['page' => max(1, $page), 'search' => $search, 'status' => $status?->value]),
            Transcription::fromArray(...),
        );
    }

    /**
     * All transcriptions, page by page as they are needed.
     *
     * @return Generator<int, Transcription>
     */
    public function all(?string $search = null, ?TranscriptionStatus $status = null): Generator
    {
        $page = 1;

        do {
            $result = $this->list($page++, $search, $status);

            yield from $result->items;
        } while ($result->hasMorePages());
    }

    /**
     * A transcription with its show notes, title suggestions and chapters.
     */
    public function get(int|Transcription $transcription): Transcription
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
     * @param int $timeoutSeconds How long to wait at most.
     * @param int $intervalSeconds How long to wait between two requests.
     * @param bool $withAiContent Also wait for show notes, title suggestions and chapters.
     *
     * @throws TranscriptionFailedException When the transcription failed.
     * @throws TimeoutException When it is not done in time; it keeps running on the server.
     */
    public function waitUntilCompleted(
        int|Transcription $transcription,
        int $timeoutSeconds = 3600,
        int $intervalSeconds = 10,
        bool $withAiContent = false,
    ): Transcription {
        $intervalSeconds = max(1, $intervalSeconds);
        $waited = 0;

        while (true) {
            $current = $this->get($transcription);

            if ($current->isFailed()) {
                throw new TranscriptionFailedException($current);
            }

            if ($current->isCompleted() && (! $withAiContent || $current->hasAiContent() || $current->errorMessage !== null)) {
                return $current;
            }

            if ($waited >= $timeoutSeconds) {
                throw new TimeoutException(sprintf('Transcription %d was not done after %d seconds; it keeps running.', $current->id, $timeoutSeconds));
            }

            ($this->sleep)($intervalSeconds);
            $waited += $intervalSeconds;
        }
    }

    /**
     * Changes the title. Null or an empty title shows the file name instead.
     */
    public function rename(int|Transcription $transcription, ?string $title): Transcription
    {
        return $this->transcription($this->connector->sendJson('PATCH', $this->path($transcription), ['title' => $title]));
    }

    /**
     * Uses one of the title suggestions as title.
     */
    public function applyTitleSuggestion(int|Transcription $transcription, int $index): Transcription
    {
        $title = $this->get($transcription)->titleSuggestions[$index]
            ?? throw new InvalidArgumentException(sprintf('The transcription has no title suggestion %d.', $index));

        return $this->rename($transcription, $title);
    }

    /**
     * Replaces the show notes. HTML beyond simple formatting, lists, links and headings is removed.
     */
    public function updateShownotes(int|Transcription $transcription, string $html): Transcription
    {
        return $this->transcription($this->connector->sendJson('PATCH', $this->path($transcription), ['shownotes' => $html]));
    }

    /**
     * Deletes the transcription with its audio file, transcript, show notes and chapters.
     */
    public function delete(int|Transcription $transcription): void
    {
        $this->connector->delete($this->path($transcription));
    }

    /**
     * Generates show notes, title suggestions and chapters again for a completed transcription.
     * Existing parts are kept. Possible 5 times per hour; then a RateLimitException follows.
     * Wait for the result with waitUntilCompleted(withAiContent: true).
     */
    public function regenerateAiContent(int|Transcription $transcription): void
    {
        $this->connector->sendJson('POST', $this->path($transcription, 'ai-content'));
    }

    /**
     * The lines of the transcript with their speakers.
     */
    public function transcript(int|Transcription $transcription): Transcript
    {
        return Transcript::fromArray(Data::array($this->connector->get($this->path($transcription, 'transcript')), 'data'));
    }

    /**
     * Saves a changed transcript, e.g. from Transcript::withCueText(). Exports and AI prompts
     * use the corrected text. A ConflictException means it was changed meanwhile: load it again.
     *
     * @return Transcript The saved transcript with its new version.
     */
    public function saveTranscript(int|Transcription $transcription, Transcript $transcript): Transcript
    {
        $cues = array_map(
            static fn (Cue $cue): array => $cue->speakerLocked ? ['text' => $cue->text] : ['text' => $cue->text, 'speaker' => $cue->speaker],
            $transcript->cues,
        );

        $response = $this->connector->sendJson('PUT', $this->path($transcription, 'transcript'), [
            'version' => $transcript->version,
            'cues' => $cues,
        ]);

        return Transcript::fromArray(Data::array($response, 'data'));
    }

    /**
     * Names speakers, e.g. `['SPEAKER_00' => 'Anna']`. Null or an empty name goes back to "Speaker n".
     *
     * @param array<string, string|null> $names Speaker id => name.
     * @return Transcript The transcript with its new version.
     */
    public function renameSpeakers(int|Transcription $transcription, Transcript $transcript, array $names): Transcript
    {
        if ($names === []) {
            throw new InvalidArgumentException('Give at least one speaker name.');
        }

        $response = $this->connector->sendJson('PUT', $this->path($transcription, 'speakers'), [
            'version' => $transcript->version,
            'speakers' => (object) $names,
        ]);

        return Transcript::fromArray(Data::array($response, 'data'));
    }

    /**
     * The chapters, sorted by their start.
     *
     * @return list<Chapter>
     */
    public function chapters(int|Transcription $transcription): array
    {
        return $this->chapterList($this->connector->get($this->path($transcription, 'chapters')));
    }

    /**
     * Replaces all chapters at once. An empty list deletes all chapters.
     *
     * @param list<Chapter> $chapters
     * @return list<Chapter>
     */
    public function replaceChapters(int|Transcription $transcription, array $chapters): array
    {
        $payload = array_map(static fn (Chapter $chapter): array => $chapter->toArray(), $chapters);

        return $this->chapterList($this->connector->sendJson('PUT', $this->path($transcription, 'chapters'), ['chapters' => $payload]));
    }

    /**
     * The transcript as subtitles, text or Podcasting 2.0 JSON.
     */
    public function downloadTranscript(int|Transcription $transcription, TranscriptFormat $format = TranscriptFormat::Srt): Download
    {
        return $this->connector->download($this->path($transcription, 'exports/transcript/'.$format->value));
    }

    /**
     * The chapters as Podlove Simple Chapters, Podcasting 2.0 JSON or text.
     */
    public function downloadChapters(int|Transcription $transcription, ChapterFormat $format = ChapterFormat::Psc): Download
    {
        return $this->connector->download($this->path($transcription, 'exports/chapters/'.$format->value));
    }

    /**
     * The show notes as HTML or text.
     */
    public function downloadShownotes(int|Transcription $transcription, ShownotesFormat $format = ShownotesFormat::Html): Download
    {
        return $this->connector->download($this->path($transcription, 'exports/shownotes/'.$format->value));
    }

    /**
     * The uploaded audio file.
     */
    public function downloadAudio(int|Transcription $transcription): Download
    {
        return $this->connector->download($this->path($transcription, 'audio'));
    }

    private function path(int|Transcription $transcription, ?string $suffix = null): string
    {
        $id = $transcription instanceof Transcription ? $transcription->id : $transcription;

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
        return array_map(Chapter::fromArray(...), Data::listOfArrays($response, 'data'));
    }
}
