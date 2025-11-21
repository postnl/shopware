<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Server;

use Postnl\Sdk\Exception\HttpException;

/**
 * Represents 5xx HTTP errors returned by the PostNL API.
 */
abstract class ServerException extends HttpException
{
}
