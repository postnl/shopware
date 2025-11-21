<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception;

use Psr\Http\Client\RequestExceptionInterface;
use Psr\Http\Message\ResponseInterface;

interface ResponseExceptionAwareInterface extends RequestExceptionInterface
{
    public function getResponse(): ResponseInterface;
}
