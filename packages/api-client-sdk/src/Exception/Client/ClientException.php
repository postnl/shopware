<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Client;

use Postnl\Sdk\Exception\HttpException;

/**
 * Represents 4xx HTTP errors returned by the PostNL API.
 */
abstract class ClientException extends HttpException
{
}
