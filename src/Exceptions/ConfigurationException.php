<?php

declare(strict_types=1);

namespace Podcasthosting\Podscribe\Exceptions;

use LogicException;

/**
 * The SDK is not set up correctly, e.g. there is no token or no PSR-18 client.
 */
class ConfigurationException extends LogicException implements PodscribeException
{
}
