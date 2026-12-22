<?php

declare(strict_types=1);

use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Exceptions\UnexpectedResponseException;
use Podcasthosting\Podscribe\Models\Chapter;
use Podcasthosting\Podscribe\Models\Pricing;
use Podcasthosting\Podscribe\Models\Transcript;
use Podcasthosting\Podscribe\Models\Transcription;

test('a transcription is read with its chapters and dates', function () {
    $transcription = Transcription::fromArray(transcriptionData());

    expect($transcription->id)->toBe(7)
        ->and($transcription->isCompleted())->toBeTrue()
        ->and($transcription->hasAiContent())->toBeTrue()
        ->and($transcription->chapters[0]->formattedStartTime())->toBe('00:01:05')
        ->and($transcription->transcribedAt->format('Y-m-d H:i'))->toBe('2026-12-21 10:00');
});

test('a transcription without a title shows its file name', function () {
    expect(Transcription::fromArray(transcriptionData(['title' => null]))->displayTitle())->toBe('folge-12.mp3');
});

test('a response with a field of the wrong type is reported', function () {
    Transcription::fromArray(transcriptionData(['id' => 'sieben']));
})->throws(UnexpectedResponseException::class, 'The field "id" of the API response is not an integer.');

test('a status the sdk does not know is reported', function () {
    Transcription::fromArray(transcriptionData(['status' => 'archived']));
})->throws(UnexpectedResponseException::class, 'The field "status" of the API response is not one of the values of');

test('changing a line returns a changed copy', function () {
    $transcript = Transcript::fromArray(transcriptData());

    $changed = $transcript->withCueText(0, 'Hallo ihr alle.');

    expect($changed->cue(0)->text)->toBe('Hallo ihr alle.')
        ->and($transcript->cue(0)->text)->toBe('Hallo zusammen.')
        ->and($changed->version)->toBe($transcript->version);
});

test('a line the transcript does not have is refused', function () {
    Transcript::fromArray(transcriptData())->withCueText(5, 'Gibt es nicht.');
})->throws(InvalidArgumentException::class);

test('the transcript as text names the speakers', function () {
    expect(Transcript::fromArray(transcriptData())->toText())->toBe("Speaker 1: Hallo zusammen.\nSpeaker 2: Schön, hier zu sein.");
});

test('a chapter needs a title and a start that is not negative', function (int $start, string $title) {
    new Chapter($start, $title);
})->with([
    'negative start' => [-1, 'Intro'],
    'empty title' => [0, '  '],
])->throws(InvalidArgumentException::class);

test('every started minute is charged', function () {
    $pricing = Pricing::fromArray([
        'currency' => 'EUR', 'cents_per_minute' => 5, 'top_up_packages' => [], 'min_top_up_in_cents' => 100,
        'max_top_up_in_cents' => 50000, 'max_upload_size_mb' => 1024, 'accepted_formats' => ['mp3'],
    ]);

    expect($pricing->costFor(60))->toBe(5)
        ->and($pricing->costFor(61))->toBe(10);
});
