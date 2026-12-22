<?php

declare(strict_types=1);

use Nyholm\Psr7\Response;
use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Exceptions\TimeoutException;
use Podcasthosting\Podscribe\Exceptions\TranscriptionFailedException;
use Podcasthosting\Podscribe\Models\Chapter;
use Podcasthosting\Podscribe\Models\ChapterFormat;
use Podcasthosting\Podscribe\Models\TranscriptFormat;
use Podcasthosting\Podscribe\Models\TranscriptionStatus;
use Podcasthosting\Podscribe\Resources\Transcriptions;

test('the list sends the filters and reads the page', function () {
    $client = mockClient(json(page([transcriptionData()], 1, 3)));

    $page = podscribe($client)->transcriptions->list(1, 'Kaffee', TranscriptionStatus::Completed);

    expect($client->getLastRequest()->getUri()->getQuery())->toBe('page=1&search=Kaffee&status=completed')
        ->and($page)->toHaveCount(1)
        ->and($page->hasMorePages())->toBeTrue()
        ->and($page->items[0]->title)->toBe('Folge 12');
});

test('all transcriptions are loaded page by page', function () {
    $client = mockClient(
        json(page([transcriptionData(['id' => 1])], 1, 2)),
        json(page([transcriptionData(['id' => 2])], 2, 2))
    );

    $ids = [];
    foreach (podscribe($client)->transcriptions->all() as $transcription) {
        $ids[] = $transcription->id;
    }

    expect($ids)->toBe([1, 2])
        ->and($client->getRequests())->toHaveCount(2);
});

test('an episode is uploaded as multipart form data', function () {
    $file = tempnam(sys_get_temp_dir(), 'podscribe').'.mp3';
    file_put_contents($file, 'ID3-audio-bytes');
    $client = mockClient(json(['data' => transcriptionData(['status' => 'pending', 'chapters' => []])], 201));

    $transcription = podscribe($client)->transcriptions->upload($file, 'folge-12.mp3');

    $request = $client->getLastRequest();
    $request->getBody()->rewind();
    $body = (string) $request->getBody();
    unlink($file);

    expect($transcription->status)->toBe(TranscriptionStatus::Pending)
        ->and($request->getMethod())->toBe('POST')
        ->and($request->getHeaderLine('Content-Type'))->toStartWith('multipart/form-data; boundary=podscribe-')
        ->and($body)->toContain('Content-Disposition: form-data; name="file"; filename="folge-12.mp3"')
        ->and($body)->toContain('ID3-audio-bytes');
});

test('a file that does not exist is not uploaded', function () {
    $client = mockClient();

    try {
        podscribe($client)->transcriptions->upload('/does/not/exist.mp3');
    } finally {
        expect($client->getRequests())->toBe([]);
    }
})->throws(InvalidArgumentException::class);

test('waiting ends when the transcription is completed', function () {
    $client = mockClient(
        json(['data' => transcriptionData(['status' => 'processing'])]),
        json(['data' => transcriptionData()])
    );
    $waits = [];
    $transcriptions = new Transcriptions(connector($client), function (int $seconds) use (&$waits): void {
        $waits[] = $seconds;
    });

    $transcription = $transcriptions->waitUntilCompleted(7, 60, 5);

    expect($transcription->isCompleted())->toBeTrue()
        ->and($waits)->toBe([5]);
});

test('waiting for the ai content goes on after the transcript', function () {
    $client = mockClient(
        json(['data' => transcriptionData(['shownotes' => null, 'title_suggestions' => null, 'chapters' => []])]),
        json(['data' => transcriptionData()])
    );
    $transcriptions = new Transcriptions(connector($client), function (int $seconds): void {
    });

    expect($transcriptions->waitUntilCompleted(7, 60, 5, true)->hasAiContent())->toBeTrue()
        ->and($client->getRequests())->toHaveCount(2);
});

test('waiting for a failed transcription throws with its reason', function () {
    $client = mockClient(json(['data' => transcriptionData(['status' => 'failed', 'error_message' => 'Keine Sprache erkannt.'])]));
    $transcriptions = new Transcriptions(connector($client), function (int $seconds): void {
    });

    $transcriptions->waitUntilCompleted(7);
})->throws(TranscriptionFailedException::class, 'Keine Sprache erkannt.');

test('waiting stops after the timeout', function () {
    $client = mockClient(
        json(['data' => transcriptionData(['status' => 'processing'])]),
        json(['data' => transcriptionData(['status' => 'processing'])])
    );
    $transcriptions = new Transcriptions(connector($client), function (int $seconds): void {
    });

    $transcriptions->waitUntilCompleted(7, 10, 10);
})->throws(TimeoutException::class);

test('title and show notes are changed', function () {
    $client = mockClient(json(['data' => transcriptionData(['title' => 'Neu'])]), json(['data' => transcriptionData()]));
    $transcriptions = podscribe($client)->transcriptions;

    $transcriptions->rename(7, 'Neu');
    expect(requestJson($client->getLastRequest()))->toBe(['title' => 'Neu']);

    $transcriptions->updateShownotes(7, '<p>Neu</p>');
    expect(requestJson($client->getLastRequest()))->toBe(['shownotes' => '<p>Neu</p>'])
        ->and((string) $client->getLastRequest()->getUri())->toBe('https://podscribe.test/api/v1/transcriptions/7');
});

test('a title suggestion becomes the title', function () {
    $client = mockClient(json(['data' => transcriptionData()]), json(['data' => transcriptionData(['title' => 'Die perfekte Röstung'])]));

    podscribe($client)->transcriptions->applyTitleSuggestion(7, 1);

    expect(requestJson($client->getLastRequest()))->toBe(['title' => 'Die perfekte Röstung']);
});

test('a transcription is deleted', function () {
    $client = mockClient(new Response(204));

    podscribe($client)->transcriptions->delete(7);

    expect($client->getLastRequest()->getMethod())->toBe('DELETE');
});

test('a changed transcript is saved with its version and every line', function () {
    $client = mockClient(json(['data' => transcriptData()]), json(['data' => transcriptData()]));
    $transcriptions = podscribe($client)->transcriptions;

    $transcript = $transcriptions->transcript(7)->withCueText(0, 'Hallo ihr alle.');
    $transcriptions->saveTranscript(7, $transcript);

    expect($client->getLastRequest()->getMethod())->toBe('PUT')
        ->and(requestJson($client->getLastRequest()))->toBe([
            'version' => str_repeat('a', 40),
            'cues' => [
                ['text' => 'Hallo ihr alle.', 'speaker' => 'SPEAKER_00'],
                ['text' => 'Schön, hier zu sein.', 'speaker' => 'SPEAKER_01'],
            ],
        ]);
});

test('speakers are named', function () {
    $client = mockClient(json(['data' => transcriptData()]), json(['data' => transcriptData()]));
    $transcriptions = podscribe($client)->transcriptions;

    $transcriptions->renameSpeakers(7, $transcriptions->transcript(7), ['SPEAKER_00' => 'Anna']);

    expect(requestJson($client->getLastRequest()))->toBe(['version' => str_repeat('a', 40), 'speakers' => ['SPEAKER_00' => 'Anna']]);
});

test('chapters are replaced', function () {
    $client = mockClient(json(['data' => [['id' => 3, 'start_time' => 0, 'start_time_formatted' => '00:00:00', 'title' => 'Intro', 'summary' => 'Worum es geht']]]));

    $chapters = podscribe($client)->transcriptions->replaceChapters(7, [new Chapter(0, 'Intro', 'Worum es geht')]);

    expect($chapters[0]->id)->toBe(3)
        ->and(requestJson($client->getLastRequest()))->toBe(['chapters' => [['start_time' => 0, 'title' => 'Intro', 'summary' => 'Worum es geht']]]);
});

test('an export is downloaded with its file name and can be saved', function () {
    $client = mockClient(new Response(200, ['Content-Type' => 'text/srt', 'Content-Disposition' => 'attachment; filename="folge-12.srt"'], "1\n00:00:00,000 --> 00:00:01,000\nHallo zusammen.\n"));
    $directory = sys_get_temp_dir();

    $download = podscribe($client)->transcriptions->downloadTranscript(7, TranscriptFormat::Srt);
    $path = $download->saveTo($directory);

    expect((string) $client->getLastRequest()->getUri())->toBe('https://podscribe.test/api/v1/transcriptions/7/exports/transcript/srt')
        ->and($download->filename)->toBe('folge-12.srt')
        ->and($path)->toBe($directory.DIRECTORY_SEPARATOR.'folge-12.srt')
        ->and(file_get_contents($path))->toContain('Hallo zusammen.');

    unlink($path);
});

test('the chapters are downloaded in the chosen format', function () {
    $client = mockClient(new Response(200, ['Content-Type' => 'application/xml'], '<psc:chapters/>'));

    $download = podscribe($client)->transcriptions->downloadChapters(7, ChapterFormat::Psc);

    expect((string) $client->getLastRequest()->getUri())->toBe('https://podscribe.test/api/v1/transcriptions/7/exports/chapters/psc')
        ->and($download->contents())->toBe('<psc:chapters/>')
        ->and($download->filename)->toBe('psc');
});
