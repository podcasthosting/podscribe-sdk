<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

/**
 * The formats of the downloads.
 */
final class ExportFormat
{
    /** Transcript as SubRip subtitles. */
    public const TRANSCRIPT_SRT = 'srt';

    /** Transcript as WebVTT subtitles. */
    public const TRANSCRIPT_VTT = 'vtt';

    /** Transcript as running text. */
    public const TRANSCRIPT_TXT = 'txt';

    /** Transcript in the Podcasting 2.0 JSON format for <podcast:transcript>. */
    public const TRANSCRIPT_JSON = 'json';

    /** Chapters as Podlove Simple Chapters (XML). */
    public const CHAPTERS_PSC = 'psc';

    /** Chapters in the Podcasting 2.0 JSON format for <podcast:chapters>. */
    public const CHAPTERS_JSON = 'json';

    /** Chapters as a list of timestamps for a description. */
    public const CHAPTERS_TXT = 'txt';

    /** Show notes as HTML for an RSS feed. */
    public const SHOWNOTES_HTML = 'html';

    /** Show notes as plain text. */
    public const SHOWNOTES_TXT = 'txt';

    public const TRANSCRIPT_FORMATS = [self::TRANSCRIPT_SRT, self::TRANSCRIPT_VTT, self::TRANSCRIPT_TXT, self::TRANSCRIPT_JSON];

    public const CHAPTER_FORMATS = [self::CHAPTERS_PSC, self::CHAPTERS_JSON, self::CHAPTERS_TXT];

    public const SHOWNOTES_FORMATS = [self::SHOWNOTES_HTML, self::SHOWNOTES_TXT];

    private function __construct()
    {
    }
}
