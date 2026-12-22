<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

/**
 * The download formats of a transcript.
 */
enum TranscriptFormat: string
{
    /** SubRip subtitles. */
    case Srt = 'srt';

    /** WebVTT subtitles. */
    case Vtt = 'vtt';

    /** Running text. */
    case Txt = 'txt';

    /** Podcasting 2.0 JSON for <podcast:transcript type="application/json">. */
    case Json = 'json';
}
