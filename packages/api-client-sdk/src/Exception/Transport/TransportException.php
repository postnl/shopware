<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Transport;

use Postnl\Sdk\Exception\PostnlException;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;

/**
 * Non-HTTP transport failures (timeouts, DNS, TLS, refused, etc.)
 */
class TransportException extends PostnlException implements NetworkExceptionInterface
{
    public function __construct(
        protected RequestInterface $request,
        string $message,
        NetworkExceptionInterface $previous,
        int $code = 0,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public function getRequest(): RequestInterface
    {
        return $this->request;
    }
}
