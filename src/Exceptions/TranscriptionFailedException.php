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
    /** @var Transcription */
    private $transcription;

    public function __construct(Transcription $transcription)
    {
        parent::__construct($transcription->getErrorMessage() ?? sprintf('Transcription %d failed.', $transcription->getId()));

        $this->transcription = $transcription;
    }

    public function getTranscription(): Transcription
    {
        return $this->transcription;
    }
}
