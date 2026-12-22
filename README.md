# Podscribe PHP SDK

The official PHP SDK for the [Podscribe](https://www.podscribe.de) API. Upload podcast episodes, get transcripts,
show notes, title suggestions and chapters, correct them and download them as SRT, VTT, Podlove Simple Chapters,
Podcasting 2.0 JSON and more.

- PHP 7.4 or newer
- Object-oriented: typed, immutable models instead of arrays
- Every error is an exception you can catch
- Works with any PSR-18 HTTP client (Guzzle, Symfony HttpClient, …)
- Token from a `.env` file or the environment

## Installation

```bash
composer require podcasthosting/podscribe-sdk
```

The SDK needs a PSR-18 HTTP client. If your project has none yet, install one, e.g.:

```bash
composer require guzzlehttp/guzzle
```

The SDK finds the installed client on its own ([php-http/discovery](https://docs.php-http.org/en/latest/discovery.html)).

## Configuration

Create a token on podscribe.de under **Settings → API tokens**. A token without *write access* can only read.

Put it into a `.env` file next to your script:

```dotenv
PODSCRIBE_API_TOKEN="1|your-token"
# Optional, e.g. for a staging instance:
# PODSCRIBE_BASE_URL=https://staging.podscribe.de/api/v1
```

```php
use Podcasthosting\Podscribe\Podscribe;

require __DIR__.'/vendor/autoload.php';

// Reads PODSCRIBE_API_TOKEN and PODSCRIBE_BASE_URL from __DIR__/.env and the environment.
$podscribe = Podscribe::fromEnv(__DIR__);

// Or only from the environment (e.g. in a container):
$podscribe = Podscribe::fromEnv();

// Or directly:
$podscribe = Podscribe::withToken('1|your-token');
```

Variables of the environment win over the `.env` file. Loading the file does not change the environment of
your process.

To use a specific HTTP client, pass it in:

```php
use Podcasthosting\Podscribe\Config;
use Podcasthosting\Podscribe\Podscribe;

$podscribe = new Podscribe(new Config('1|your-token'), new \GuzzleHttp\Client(['timeout' => 120]));
```

## Usage

### Upload an episode and wait for the result

```php
$transcriptions = $podscribe->transcriptions();

$transcription = $transcriptions->upload('/path/to/episode-12.mp3');

// Polls every 10 seconds, for up to one hour. true also waits for show notes, titles and chapters.
$transcription = $transcriptions->waitUntilCompleted($transcription, 3600, 10, true);

echo $transcription->getLanguage();          // "de"
echo $transcription->getShownotes();         // HTML for your RSS feed
print_r($transcription->getTitleSuggestions());

foreach ($transcription->getChapters() as $chapter) {
    echo $chapter->getFormattedStartTime().' '.$chapter->getTitle().PHP_EOL;
}
```

The balance must cover the length of the episode. The price is charged when the transcription starts and
refunded if it fails.

### List transcriptions

```php
use Podcasthosting\Podscribe\Models\TranscriptionStatus;

$page = $transcriptions->list(1, 'coffee', TranscriptionStatus::COMPLETED);

echo $page->getTotal();

foreach ($page as $transcription) {
    echo $transcription->getDisplayTitle().PHP_EOL;
}

// All of them, loaded page by page as needed:
foreach ($transcriptions->all() as $transcription) {
    // ...
}
```

### Title and show notes

```php
$transcriptions->rename(7, 'Episode 12: Coffee');
$transcriptions->applyTitleSuggestion(7, 0);
$transcriptions->updateShownotes(7, '<p>All about coffee.</p>');

// Generate show notes, titles and chapters again (5 times per hour):
$transcriptions->regenerateAiContent(7);
```

### Correct the transcript

Models are immutable: `with…()` returns a changed copy.

```php
$transcript = $transcriptions->transcript(7);

foreach ($transcript->getCues() as $index => $cue) {
    printf("[%s] %s: %s\n", $cue->getStart(), $transcript->getSpeakerName($cue->getSpeaker()), $cue->getText());
}

$transcript = $transcript->withCueText(0, 'Hello everybody.');
$transcript = $transcriptions->saveTranscript(7, $transcript);

$transcript = $transcriptions->renameSpeakers(7, $transcript, ['SPEAKER_00' => 'Anna', 'SPEAKER_01' => 'Ben']);
```

An empty text removes a line. If someone changed the transcript meanwhile, `saveTranscript()` throws a
`ConflictException`: load the transcript again and repeat your change.

### Chapters

```php
use Podcasthosting\Podscribe\Models\Chapter;

$transcriptions->replaceChapters(7, [
    Chapter::create(0, 'Intro'),
    Chapter::create(125, 'Roasting', 'From the green bean to the roast'),
]);

$chapters = $transcriptions->chapters(7);
```

### Downloads

```php
use Podcasthosting\Podscribe\Models\ExportFormat;

$transcriptions->downloadTranscript(7, ExportFormat::TRANSCRIPT_VTT)->saveTo(__DIR__.'/exports'); // directory or file
$transcriptions->downloadChapters(7, ExportFormat::CHAPTERS_PSC)->saveTo(__DIR__.'/chapters.xml');

$html = $transcriptions->downloadShownotes(7, ExportFormat::SHOWNOTES_HTML)->getContents();

$transcriptions->downloadAudio(7)->saveTo('/tmp'); // streamed to disk
```

| Method | Formats |
| --- | --- |
| `downloadTranscript()` | `srt`, `vtt`, `txt`, `json` (Podcasting 2.0) |
| `downloadChapters()` | `psc` (Podlove Simple Chapters), `json` (Podcasting 2.0), `txt` |
| `downloadShownotes()` | `html`, `txt` |

### Account and balance

```php
$user = $podscribe->account()->get();
echo $user->getCreditBalance(); // euro cents

$podscribe->account()->update('Anna', 'en'); // name, language of the API messages

$pricing = $podscribe->billing()->pricing();
echo $pricing->costFor(3600); // cost of a one-hour episode in euro cents

foreach ($podscribe->billing()->allTransactions() as $transaction) {
    echo $transaction->getType().' '.$transaction->getAmount().PHP_EOL;
}

// Top up 25 €: open the URL in a browser to pay.
$checkout = $podscribe->billing()->checkout(2500);
header('Location: '.$checkout->getUrl());
```

Amounts are always euro cents, times are seconds.

## Error handling

Every exception of the SDK implements `PodscribeException`.

```php
use Podcasthosting\Podscribe\Exceptions\AuthenticationException;
use Podcasthosting\Podscribe\Exceptions\PodscribeException;
use Podcasthosting\Podscribe\Exceptions\RateLimitException;
use Podcasthosting\Podscribe\Exceptions\ValidationException;

try {
    $transcriptions->upload('/path/to/episode.mp3');
} catch (ValidationException $exception) {
    echo $exception->getFirstError('file'); // e.g. "Insufficient balance."
} catch (RateLimitException $exception) {
    sleep($exception->getRetryAfter() ?? 60);
} catch (AuthenticationException $exception) {
    // The token is wrong or was revoked.
} catch (PodscribeException $exception) {
    // Everything else.
}
```

| Exception | When |
| --- | --- |
| `AuthenticationException` | 401: token missing, wrong or revoked |
| `AuthorizationException` | 403: read-only token, a transcription of another account, an export of an unfinished transcription, an unconfirmed email address |
| `NotFoundException` | 404: the transcription or file does not exist |
| `ConflictException` | 409: the transcript was changed meanwhile, or the transcription is not completed yet |
| `ValidationException` | 422: the input was refused; `getErrors()` lists the messages per field |
| `RateLimitException` | 429: too many requests (60/min) or AI runs (5/h); `getRetryAfter()` in seconds |
| `ServerException` | 5xx: an error at Podscribe |
| `ApiException` | Base class of all of the above; `getStatusCode()`, `getResponse()`, `getBody()` |
| `TransportException` | The request did not reach the API (network, timeout) |
| `UnexpectedResponseException` | The API answered with something unreadable |
| `TranscriptionFailedException` | `waitUntilCompleted()`: the transcription failed; `getTranscription()` |
| `TimeoutException` | `waitUntilCompleted()`: not done in time; it keeps running |
| `ConfigurationException` | No token, an invalid base URL or no PSR-18 client |
| `InvalidArgumentException` | Refused before sending, e.g. a file that does not exist |

The API sends its messages in the language of the account (`de` or `en`).

## API documentation

All endpoints are documented at [podscribe.de/docs/api](https://www.podscribe.de/docs/api).

## Development

```bash
composer install
composer test      # Pest
composer analyse   # PHPStan, level max
```

## License

MIT
