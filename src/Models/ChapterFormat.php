<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

/**
 * The download formats of the chapters.
 */
enum ChapterFormat: string
{
    /** Podlove Simple Chapters (XML). */
    case Psc = 'psc';

    /** Podcasting 2.0 JSON for <podcast:chapters>. */
    case Json = 'json';

    /** A list of timestamps for a description. */
    case Txt = 'txt';
}
