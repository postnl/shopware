<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception;

use Postnl\Sdk\Exception\Transport\TransportException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Client\RequestExceptionInterface;

final class ExceptionNormalizer
{
    /**
     * @throws RequestExceptionInterface
     * @throws ClientExceptionInterface
     */
    public static function fromException(ClientExceptionInterface $clientException): HttpException|TransportException
    {
        if ($clientException instanceof ResponseExceptionAwareInterface) {
            $request = $clientException->getRequest();
            $response = $clientException->getResponse();

            return HttpException::fromRequestException(
                request: $request,
                response: $response,
                previous: $clientException
            );
        }

        if ($clientException instanceof NetworkExceptionInterface) {
            return new TransportException(
                request: $clientException->getRequest(),
                message: $clientException->getMessage(),
                previous: $clientException
            );
        }

        throw $clientException;
    }
}
