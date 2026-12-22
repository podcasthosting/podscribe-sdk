<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

/**
 * The states of a transcription.
 */
enum TranscriptionStatus: string
{
    /** Uploaded, waiting for the recognition. */
    case Pending = 'pending';

    /** The recognition is running. */
    case Processing = 'processing';

    /** The transcript is done; the AI content may still follow. */
    case Completed = 'completed';

    /** The recognition failed; the charge was refunded. */
    case Failed = 'failed';

    /**
     * Whether the transcription is done, successfully or not.
     */
    public function isFinished(): bool
    {
        return $this === self::Completed || $this === self::Failed;
    }
}
