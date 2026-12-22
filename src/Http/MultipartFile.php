<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Http;

use Podcasthosting\Podscribe\Exceptions\InvalidArgumentException;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

/**
 * A multipart/form-data body with one file. The file is copied in chunks into a
 * temporary stream, which PHP keeps on disk once it grows beyond 2 MB.
 *
 * @internal
 */
final class MultipartFile
{
    private string $boundary;

    private StreamInterface $stream;

    public function __construct(StreamFactoryInterface $streamFactory, string $field, string $path, ?string $filename = null)
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException(sprintf('The file "%s" does not exist or cannot be read.', $path));
        }

        $source = fopen($path, 'rb');
        $body = fopen('php://temp', 'w+b');

        if ($source === false || $body === false) {
            throw new InvalidArgumentException(sprintf('The file "%s" cannot be opened.', $path));
        }

        $this->boundary = 'podscribe-'.bin2hex(random_bytes(16));
        $filename = $filename ?? basename($path);

        fwrite($body, '--'.$this->boundary."\r\n");
        fwrite($body, sprintf("Content-Disposition: form-data; name=\"%s\"; filename=\"%s\"\r\n", $field, self::escapeQuoted($filename)));
        fwrite($body, 'Content-Type: '.self::mimeType($path)."\r\n\r\n");
        stream_copy_to_stream($source, $body);
        fwrite($body, "\r\n--".$this->boundary."--\r\n");
        fclose($source);
        rewind($body);

        $this->stream = $streamFactory->createStreamFromResource($body);
    }

    public function getStream(): StreamInterface
    {
        return $this->stream;
    }

    public function getContentType(): string
    {
        return 'multipart/form-data; boundary='.$this->boundary;
    }

    private static function escapeQuoted(string $value): string
    {
        return str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $value);
    }

    private static function mimeType(string $path): string
    {
        $type = function_exists('mime_content_type') ? @mime_content_type($path) : false;

        return is_string($type) && $type !== '' ? $type : 'application/octet-stream';
    }
}
