<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe;

use Dotenv\Dotenv;
use Dotenv\Exception\ExceptionInterface as DotenvException;
use Podcasthosting\Podscribe\Exceptions\ConfigurationException;

/**
 * Token and address of the API.
 */
final readonly class Config
{
    public const DEFAULT_BASE_URL = 'https://www.podscribe.de/api/v1';

    public const ENV_TOKEN = 'PODSCRIBE_API_TOKEN';

    public const ENV_BASE_URL = 'PODSCRIBE_BASE_URL';

    public string $token;

    public string $baseUrl;

    public function __construct(#[\SensitiveParameter] string $token, ?string $baseUrl = null)
    {
        if (trim($token) === '') {
            throw new ConfigurationException(sprintf('The API token is missing. Create one under Settings → API tokens and set %s.', self::ENV_TOKEN));
        }

        $baseUrl = rtrim($baseUrl !== null && $baseUrl !== '' ? $baseUrl : self::DEFAULT_BASE_URL, '/');

        if (filter_var($baseUrl, FILTER_VALIDATE_URL) === false || preg_match('#^https?://#i', $baseUrl) !== 1) {
            throw new ConfigurationException(sprintf('The base URL "%s" is no http(s) URL.', $baseUrl));
        }

        $this->token = trim($token);
        $this->baseUrl = $baseUrl;
    }

    /**
     * Reads PODSCRIBE_API_TOKEN and PODSCRIBE_BASE_URL from the environment and,
     * when given, from a .env file in the directory. Variables of the environment
     * win over the file. The file does not change the environment of the process.
     *
     * @param string|null $directory The directory of the .env file; null reads only the environment.
     */
    public static function fromEnvironment(?string $directory = null, string $file = '.env'): self
    {
        $values = [];

        if ($directory !== null) {
            if (! is_dir($directory)) {
                throw new ConfigurationException(sprintf('The directory "%s" does not exist.', $directory));
            }

            // Checked here: phpdotenv reports a missing file as a (suppressed) PHP warning.
            if (! is_file($directory.DIRECTORY_SEPARATOR.$file)) {
                return new self(self::read(self::ENV_TOKEN, []) ?? '', self::read(self::ENV_BASE_URL, []));
            }

            try {
                $values = Dotenv::createArrayBacked($directory, $file)->safeLoad();
            } catch (DotenvException $exception) {
                throw new ConfigurationException(sprintf('The file "%s" cannot be read: %s', $file, $exception->getMessage()), 0, $exception);
            }
        }

        return new self(
            self::read(self::ENV_TOKEN, $values) ?? '',
            self::read(self::ENV_BASE_URL, $values),
        );
    }

    /**
     * @param array<string, string|null> $fileValues
     */
    private static function read(string $name, array $fileValues): ?string
    {
        foreach ([$_ENV[$name] ?? null, $_SERVER[$name] ?? null, getenv($name)] as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        $value = $fileValues[$name] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
