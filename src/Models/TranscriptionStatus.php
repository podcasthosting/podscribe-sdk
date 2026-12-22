<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

/**
 * The states of a transcription.
 */
final class TranscriptionStatus
{
    /** Uploaded, waiting for the recognition. */
    public const PENDING = 'pending';

    /** The recognition is running. */
    public const PROCESSING = 'processing';

    /** The transcript is done; the AI content may still follow. */
    public const COMPLETED = 'completed';

    /** The recognition failed; the charge was refunded. */
    public const FAILED = 'failed';

    private function __construct()
    {
    }
}
