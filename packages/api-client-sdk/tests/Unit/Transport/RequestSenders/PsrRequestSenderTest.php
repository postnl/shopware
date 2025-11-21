<?php

namespace Tests\Unit\Transport\RequestSenders;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Transport\RequestSenders\PsrRequestSender;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;

final class PsrRequestSenderTest extends TestCase
{
    private ClientInterface&MockObject $clientMock;
    private RequestInterface&MockObject $requestMock;
    private ResponseInterface&MockObject $responseMock;
    private PsrRequestSender $sender;

    protected function setUp(): void
    {
        $this->clientMock = $this->createMock(ClientInterface::class);
        $this->requestMock = $this->createMock(RequestInterface::class);
        $this->responseMock = $this->createMock(ResponseInterface::class);

        $this->sender = new PsrRequestSender($this->clientMock);
    }

    public function testSendRequestWithoutOptions(): void
    {
        $this->clientMock->expects($this->once())
            ->method('sendRequest')
            ->with($this->requestMock)
            ->willReturn($this->responseMock);

        $result = $this->sender->sendRequest($this->requestMock);

        $this->assertSame($this->responseMock, $result);
    }

    public function testSendRequestWithHeaders(): void
    {
        $modifiedRequest = $this->createMock(RequestInterface::class);

        $options = [
            'headers' => [
                'Content-Type' => 'application/json',
                'X-Custom-Header' => 'custom-value',
            ],
        ];

        $this->requestMock->expects($this->exactly(2))
            ->method('withAddedHeader')
            ->willReturnCallback(function ($name, $value) use ($modifiedRequest) {
                static $callCount = 0;
                $callCount++;

                if ($callCount === 1) {
                    $this->assertEquals('Content-Type', $name);
                    $this->assertEquals('application/json', $value);
                    return $this->requestMock;
                }

                $this->assertEquals('X-Custom-Header', $name);
                $this->assertEquals('custom-value', $value);

                return $modifiedRequest;
            });

        $this->clientMock->expects($this->once())
            ->method('sendRequest')
            ->with($modifiedRequest)
            ->willReturn($this->responseMock);

        $result = $this->sender->sendRequest($this->requestMock, $options);

        $this->assertSame($this->responseMock, $result);
    }

    public function testSendRequestWithBody(): void
    {
        $modifiedRequest = $this->createMock(RequestInterface::class);
        $body = $this->createMock(StreamInterface::class);

        $options = [
            'body' => $body,
        ];

        $this->requestMock->expects($this->once())
            ->method('withBody')
            ->with($body)
            ->willReturn($modifiedRequest);

        $this->clientMock->expects($this->once())
            ->method('sendRequest')
            ->with($modifiedRequest)
            ->willReturn($this->responseMock);

        $result = $this->sender->sendRequest($this->requestMock, $options);

        $this->assertSame($this->responseMock, $result);
    }

    public function testSendRequestWithQueryParameters(): void
    {
        $modifiedRequest = $this->createMock(RequestInterface::class);
        $uri = $this->createMock(UriInterface::class);
        $modifiedUri = $this->createMock(UriInterface::class);

        $options = [
            'query' => [
                'foo' => 'bar',
                'baz' => 'qux',
            ],
        ];

        $this->requestMock->expects($this->once())
            ->method('getUri')
            ->willReturn($uri);

        $uri->expects($this->once())
            ->method('withQuery')
            ->with('foo=bar&baz=qux')
            ->willReturn($modifiedUri);

        $this->requestMock->expects($this->once())
            ->method('withUri')
            ->with($modifiedUri)
            ->willReturn($modifiedRequest);

        $this->clientMock->expects($this->once())
            ->method('sendRequest')
            ->with($modifiedRequest)
            ->willReturn($this->responseMock);

        $result = $this->sender->sendRequest($this->requestMock, $options);

        $this->assertSame($this->responseMock, $result);
    }

    public function testSendRequestWithAllOptions(): void
    {
        $requestAfterHeaders = $this->createMock(RequestInterface::class);
        $requestAfterBody = $this->createMock(RequestInterface::class);
        $requestAfterQuery = $this->createMock(RequestInterface::class);
        $body = $this->createMock(StreamInterface::class);
        $uri = $this->createMock(UriInterface::class);
        $modifiedUri = $this->createMock(UriInterface::class);

        $options = [
            'headers' => [
                'Authorization' => 'Bearer token',
            ],
            'body' => $body,
            'query' => [
                'page' => '1',
            ],
        ];

        $this->requestMock->expects($this->once())
            ->method('withAddedHeader')
            ->with('Authorization', 'Bearer token')
            ->willReturn($requestAfterHeaders);

        $requestAfterHeaders->expects($this->once())
            ->method('withBody')
            ->with($body)
            ->willReturn($requestAfterBody);

        $requestAfterBody->expects($this->once())
            ->method('getUri')
            ->willReturn($uri);

        $uri->expects($this->once())
            ->method('withQuery')
            ->with('page=1')
            ->willReturn($modifiedUri);

        $requestAfterBody->expects($this->once())
            ->method('withUri')
            ->with($modifiedUri)
            ->willReturn($requestAfterQuery);

        $this->clientMock->expects($this->once())
            ->method('sendRequest')
            ->with($requestAfterQuery)
            ->willReturn($this->responseMock);

        $result = $this->sender->sendRequest($this->requestMock, $options);

        $this->assertSame($this->responseMock, $result);
    }

    public function testSendRequestWithEmptyOptions(): void
    {
        $this->clientMock->expects($this->once())
            ->method('sendRequest')
            ->with($this->requestMock)
            ->willReturn($this->responseMock);

        $result = $this->sender->sendRequest($this->requestMock, []);

        $this->assertSame($this->responseMock, $result);
    }

    public function testSendRequestWithMultipleHeaders(): void
    {
        $options = [
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'X-API-Key' => 'secret',
            ],
        ];

        $this->requestMock->expects($this->exactly(3))
            ->method('withAddedHeader')
            ->willReturnSelf();

        $this->clientMock->expects($this->once())
            ->method('sendRequest')
            ->willReturn($this->responseMock);

        $result = $this->sender->sendRequest($this->requestMock, $options);

        $this->assertSame($this->responseMock, $result);
    }
}
