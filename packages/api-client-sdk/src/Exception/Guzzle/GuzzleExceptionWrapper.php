<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Guzzle;

use Exception;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Postnl\Sdk\Exception\ResponseExceptionAwareInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

class GuzzleExceptionWrapper extends Exception implements ResponseExceptionAwareInterface
{
    /** @throws GuzzleException */
    public function __construct(private readonly RequestException $exception)
    {
        if (!$this->exception->hasResponse()) {
            throw $this->exception;
        }

        parent::__construct(
            message: $this->exception->getMessage(),
            code: $this->exception->getCode(),
            previous: $this->exception->getPrevious()
        );
    }

    public function getResponse(): ResponseInterface
    {
        return $this->exception->getResponse();
    }

    public function getRequest(): RequestInterface
    {
        return $this->exception->getRequest();
    }
}
