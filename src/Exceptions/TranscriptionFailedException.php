<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

use Podcasthosting\Podscribe\Models\Transcription;
use RuntimeException;

/**
 * A transcription that was waited for ended with the status `failed`. The charge has been refunded.
 */
class TranscriptionFailedException extends RuntimeException implements PodscribeException
{
    public function __construct(private readonly Transcription $transcription)
    {
        parent::__construct($transcription->errorMessage ?? sprintf('Transcription %d failed.', $transcription->id));
    }

    public function getTranscription(): Transcription
    {
        return $this->transcription;
    }
}
