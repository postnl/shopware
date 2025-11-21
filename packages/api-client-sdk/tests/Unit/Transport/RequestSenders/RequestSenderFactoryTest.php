<?php

namespace Tests\Unit\Transport\RequestSenders;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Transport\RequestSenders\GuzzleRequestSender;
use Postnl\Sdk\Transport\RequestSenders\PsrRequestSender;
use Postnl\Sdk\Transport\RequestSenders\RequestSenderFactory;
use Postnl\Sdk\Transport\RequestSenders\RequestSenderInterface;
use Psr\Http\Client\ClientInterface as PsrClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class RequestSenderFactoryTest extends TestCase
{
    private RequestSenderFactory $factory;

    protected function setUp(): void
    {
        $this->factory = new RequestSenderFactory();
    }

    public function testCreateReturnsGuzzleRequestSenderForGuzzleClient(): void
    {
        $client = $this->createMock(ClientInterface::class);

        $result = $this->factory->create($client);

        $this->assertInstanceOf(GuzzleRequestSender::class, $result);
        $this->assertInstanceOf(RequestSenderInterface::class, $result);
    }

    public function testCreateReturnsPsrRequestSenderForPsrClient(): void
    {
        $client = $this->createMock(PsrClientInterface::class);

        $result = $this->factory->create($client);

        $this->assertInstanceOf(PsrRequestSender::class, $result);
        $this->assertInstanceOf(RequestSenderInterface::class, $result);
    }

    public function testCreateWithMixedClientImplementation(): void
    {
        $bothClient = new class implements ClientInterface, PsrClientInterface {
            /** @param array<string, mixed> $options */
            public function send(RequestInterface $request, array $options = []): ResponseInterface
            {
                return $this->sendAsync($request, $options)->wait();
            }

            /** @param array<string, mixed> $options */
            public function sendAsync(RequestInterface $request, array $options = []): PromiseInterface
            {
                return $this->requestAsync($request->getMethod(), $request->getUri(), $options);
            }

            /** @param array<string, mixed> $options */
            public function request(string $method, $uri, array $options = []): ResponseInterface
            {
                return $this->requestAsync($method, $uri, $options)->wait();
            }

            /** @param array<string, mixed> $options */
            public function requestAsync(string $method, $uri, array $options = []): PromiseInterface
            {
                return new FulfilledPromise(123);
            }

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return new Response();
            }

            public function getConfig(?string $option = null): mixed
            {
                return $option === null ? [] : null;
            }
        };

        $result = $this->factory->create($bothClient);

        $this->assertInstanceOf(GuzzleRequestSender::class, $result);
    }
}
