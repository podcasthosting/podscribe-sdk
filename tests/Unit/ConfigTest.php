<?php

declare(strict_types=1);

use Podcasthosting\Podscribe\Config;
use Podcasthosting\Podscribe\Exceptions\ConfigurationException;

beforeEach(function () {
    $this->directory = sys_get_temp_dir().'/podscribe-sdk-'.bin2hex(random_bytes(4));
    mkdir($this->directory);
    unset($_ENV[Config::ENV_TOKEN], $_SERVER[Config::ENV_TOKEN], $_ENV[Config::ENV_BASE_URL], $_SERVER[Config::ENV_BASE_URL]);
    putenv(Config::ENV_TOKEN);
    putenv(Config::ENV_BASE_URL);
});

afterEach(function () {
    array_map('unlink', glob($this->directory.'/{,.}[!.]*', GLOB_BRACE) ?: []);
    rmdir($this->directory);
    putenv(Config::ENV_TOKEN);
});

test('the token and the base url are read from a .env file', function () {
    file_put_contents($this->directory.'/.env', "PODSCRIBE_API_TOKEN=\"1|abc\"\nPODSCRIBE_BASE_URL=https://staging.podscribe.de/api/v1/\n");

    $config = Config::fromEnvironment($this->directory);

    expect($config->token)->toBe('1|abc')
        ->and($config->baseUrl)->toBe('https://staging.podscribe.de/api/v1');
});

test('reading the .env file leaves the environment of the process alone', function () {
    file_put_contents($this->directory.'/.env', "PODSCRIBE_API_TOKEN=1|abc\n");

    Config::fromEnvironment($this->directory);

    expect(getenv(Config::ENV_TOKEN))->toBeFalse()
        ->and($_ENV)->not->toHaveKey(Config::ENV_TOKEN);
});

test('a variable of the environment wins over the .env file', function () {
    file_put_contents($this->directory.'/.env', "PODSCRIBE_API_TOKEN=1|from-file\n");
    putenv('PODSCRIBE_API_TOKEN=1|from-env');

    expect(Config::fromEnvironment($this->directory)->token)->toBe('1|from-env');
});

test('a missing .env file is skipped without a php warning', function () {
    putenv('PODSCRIBE_API_TOKEN=1|from-env');
    $warnings = [];
    set_error_handler(function (int $level, string $message) use (&$warnings): bool {
        $warnings[] = $message;

        return true;
    });

    try {
        $config = Config::fromEnvironment($this->directory);
    } finally {
        restore_error_handler();
    }

    expect($config->token)->toBe('1|from-env')
        ->and($warnings)->toBe([]);
});

test('the production api is the default base url', function () {
    expect((new Config('1|abc'))->baseUrl)->toBe(Config::DEFAULT_BASE_URL);
});

test('a missing token is refused', function () {
    Config::fromEnvironment($this->directory);
})->throws(ConfigurationException::class, 'The API token is missing.');

test('a base url that is no http url is refused', function () {
    new Config('1|abc', 'ftp://podscribe.de');
})->throws(ConfigurationException::class);

test('a .env directory that does not exist is refused', function () {
    Config::fromEnvironment($this->directory.'/missing');
})->throws(ConfigurationException::class);
