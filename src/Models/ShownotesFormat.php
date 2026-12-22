<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

/**
 * The download formats of the show notes.
 */
enum ShownotesFormat: string
{
    /** HTML for the description of an RSS feed. */
    case Html = 'html';

    /** Plain text. */
    case Txt = 'txt';
}
