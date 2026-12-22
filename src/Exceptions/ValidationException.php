<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

/**
 * HTTP 422: The input was refused, e.g. a file that is no audio or a balance that does not cover it.
 */
class ValidationException extends ApiException
{
    /**
     * The messages per field, e.g. `['file' => ['Insufficient balance.']]`.
     *
     * @return array<string, list<string>>
     */
    public function getErrors(): array
    {
        $body = $this->getBody();
        $errors = [];

        if (! isset($body['errors']) || ! is_array($body['errors'])) {
            return [];
        }

        foreach ($body['errors'] as $field => $messages) {
            $errors[(string) $field] = array_values(array_filter((array) $messages, 'is_string'));
        }

        return $errors;
    }

    /**
     * The first message of a field, or null when the field has none.
     */
    public function getFirstError(string $field): ?string
    {
        return $this->getErrors()[$field][0] ?? null;
    }
}
