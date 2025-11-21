<?php

namespace Tests\Unit\Transport\RequestSenders;

use GuzzleHttp\ClientInterface;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Transport\RequestSenders\GuzzleRequestSender;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class GuzzleRequestSenderTest extends TestCase
{
    public function testItSendsRequestsUsingGuzzleClient(): void
    {
        $clientMock  = $this->createMock(ClientInterface::class);
        $request     = $this->createMock(RequestInterface::class);
        $response    = $this->createMock(ResponseInterface::class);
        $requestSender = new GuzzleRequestSender($clientMock);

        $options = ['headers' => ['Content-Type' => 'application/json']];

        $clientMock->expects($this->once())
            ->method('send')
            ->with($request, $options)
            ->willReturn($response);

        $actualResponse = $requestSender->sendRequest($request, $options);

        $this->assertSame($response, $actualResponse);
    }
}
