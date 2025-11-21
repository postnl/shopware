<?php

declare(strict_types=1);

namespace Tests\Feature\Client;

use Postnl\Sdk\Exception\Guzzle\GuzzleExceptionWrapper;
use Tests\Feature\AbstractTestCase;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Postnl\Sdk\Exception\Client\AuthenticationException;
use Postnl\Sdk\Exception\ExceptionNormalizer;
use Postnl\Sdk\Exception\Transport\TransportException;

final class ExceptionFactoryTest extends AbstractTestCase
{
    public function testAuthenticationExceptionIsEnriched(): void
    {
        $request = new Request('GET', 'https://example.test/resource');
        $response = new Response(401, ['X-Request-Id' => ['abc123']], 'Unauthorized body');

        $guzzleException = new RequestException('Unauthorized', $request, $response);
        $guzzleExceptionWrapper = new GuzzleExceptionWrapper($guzzleException);

        $exception = ExceptionNormalizer::fromException($guzzleExceptionWrapper);

        $this->assertInstanceOf(AuthenticationException::class, $exception);

        $this->assertSame(401, $exception->getStatusCode());
        $this->assertSame('Unauthorized', $exception->getResponse()->getReasonPhrase());
        $this->assertSame('Unauthorized body', (string) $exception->getResponse()->getBody());
        $this->assertSame(['X-Request-Id' => ['abc123']], $exception->getResponse()->getHeaders());
        $this->assertSame('GET', $exception->getRequest()->getMethod());
    }

    public function testNetworkExceptionContainsRequestContext(): void
    {
        $request = new Request('POST', 'https://example.test/resource');
        $guzzleException = new ConnectException('Connection timed out', $request);

        $exception = ExceptionNormalizer::fromException($guzzleException);
        $this->assertInstanceOf(TransportException::class, $exception);

        $this->assertSame('Connection timed out', $exception->getMessage());
    }
}
