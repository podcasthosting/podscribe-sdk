<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Models;

use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Podcasthosting\Podscribe\Exceptions\TransportException;
use Psr\Http\Message\StreamInterface;
use Stringable;

/**
 * A downloaded file: an export or the audio. The content is read as a stream,
 * so large audio files are not held in memory when saved.
 */
final readonly class Download implements Stringable
{
    /**
     * @param string $filename The file name the API suggests, e.g. `folge-12.srt`.
     */
    public function __construct(
        public StreamInterface $stream,
        public string $contentType,
        public string $filename,
    ) {
    }

    /**
     * The whole content as a string.
     */
    public function contents(): string
    {
        if ($this->stream->isSeekable()) {
            $this->stream->rewind();
        }

        return $this->stream->getContents();
    }

    /**
     * Saves the file. A directory as path saves it there under $filename.
     *
     * @return string The path of the saved file.
     */
    public function saveTo(string $path): string
    {
        if (is_dir($path)) {
            $path = rtrim($path, '/\\').DIRECTORY_SEPARATOR.$this->filename;
        }

        $handle = @fopen($path, 'wb') ?: throw new InvalidArgumentException(sprintf('The file "%s" cannot be written.', $path));

        try {
            if ($this->stream->isSeekable()) {
                $this->stream->rewind();
            }

            while (! $this->stream->eof()) {
                if (fwrite($handle, $this->stream->read(1048576)) === false) {
                    throw new TransportException(sprintf('Writing "%s" failed.', $path));
                }
            }
        } finally {
            fclose($handle);
        }

        return $path;
    }

    public function __toString(): string
    {
        return $this->contents();
    }
}
