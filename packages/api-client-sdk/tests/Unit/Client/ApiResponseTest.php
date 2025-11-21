<?php

declare(strict_types=1);

namespace Tests\Unit\Client;

use PHPUnit\Framework\MockObject\MockObject;
use Postnl\Sdk\Client\AbstractApiResponse;
use Postnl\Sdk\Client\ResponseComponents\HttpHeader;
use Postnl\Sdk\Enums\HttpHeader as HttpHeaders;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use Tests\Feature\AbstractTestCase;

class ApiResponseTest extends AbstractTestCase
{
    private ResponseInterface&MockObject $responseMock;

    private AbstractApiResponse $apiResponse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->responseMock = $this->createMock(ResponseInterface::class);

        $this->apiResponse = $this->getMockForAbstractClass(AbstractApiResponse::class, [$this->responseMock]);
    }

    public function testItReturnsSuccessStatus(): void
    {
        $this->responseMock->expects($this->once())
            ->method('getStatusCode')
            ->willReturn(200);

        $this->assertTrue($this->apiResponse->isSuccess());
    }

    public function testItReturnsUnsuccessfulStatus(): void
    {
        $this->responseMock->expects($this->once())
            ->method('getStatusCode')
            ->willReturn(500);

        $this->assertFalse($this->apiResponse->isSuccess());
    }

    public function testItReturnsStatusCode(): void
    {
        $this->responseMock->expects($this->once())
            ->method('getStatusCode')
            ->willReturn(200);

        $this->assertEquals(200, $this->apiResponse->statusCode());
    }

    public function testItReturnsHeaders(): void
    {
        $this->responseMock->expects($this->once())
            ->method('getHeaders')
            ->willReturn([
                'Content-Type' => [HttpHeaders::CONTENT_TYPE->commonValue()],
                'X-RateLimit-Limit' => ['100'],
                'X-RateLimit-Remaining' => ['99'],
            ]);

        $headers = $this->apiResponse->headers();

        $this->assertCount(3, $headers);

        foreach ($headers as $header) {
            $this->assertInstanceOf(HttpHeader::class, $header);
        }

        $this->assertCount(3, $this->apiResponse->headers());
    }

    public function testItReturnsBody(): void
    {
        $bodyMock = $this->createMock(StreamInterface::class);
        $bodyMock->method('__toString')->willReturn('{}');

        $responseMock = $this->createMock(ResponseInterface::class);
        $responseMock->method('getBody')->willReturn($bodyMock);

        // TODO: getMockForAbstractClass() marked as deprecated
        $this->apiResponse = $this->getMockForAbstractClass(AbstractApiResponse::class, [$responseMock]);

        $this->assertEquals('{}', $this->apiResponse->body());
    }

    public function testItReturnsRequestId(): void
    {
        $this->responseMock->expects($this->once())
            ->method('getHeaders')
            ->willReturn([
                'Content-Type' => [HttpHeaders::CONTENT_TYPE->commonValue()],
                'X-RateLimit-Limit' => ['100'],
                'X-RateLimit-Remaining' => ['99'],
                'x-correlation-id' => ['123'],
            ]);

        $this->assertEquals('123', $this->apiResponse->requestId());
        $this->assertEquals('123', $this->apiResponse->requestId());
    }

    public function testItReturnsNullWhenRequestIdNotExists(): void
    {
        $this->responseMock->expects($this->once())
            ->method('getHeaders')
            ->willReturn([
                'Content-Type' => [HttpHeaders::CONTENT_TYPE->commonValue()],
                'X-RateLimit-Limit' => ['100'],
                'X-RateLimit-Remaining' => ['99'],
            ]);

        $this->assertNull($this->apiResponse->requestId());
    }

    public function testItReturnsEmptyRateLimitObjectIfHeadersNotExists(): void
    {
        $this->responseMock->expects($this->once())
            ->method('getHeaders')
            ->willReturn([
                'Content-Type' => [HttpHeaders::CONTENT_TYPE->commonValue()],
            ]);

        $rateLimit = $this->apiResponse->rateLimit();

        $this->assertNull($rateLimit->limit);
        $this->assertNull($rateLimit->remaining);
        $this->assertNull($rateLimit->reset);
        $this->assertNull($rateLimit->retryAfter);
    }

    public function testItReturnsRateLimitObject(): void
    {
        $this->responseMock->expects($this->once())
            ->method('getHeaders')
            ->willReturn([
                'Content-Type' => [HttpHeaders::CONTENT_TYPE->commonValue()],
                'X-RateLimit-Limit' => ['100'],
                'X-RateLimit-Remaining' => ['99'],
                'X-RateLimit-Reset' => ['1600000000'],
                'X-RateLimit-RetryAfter' => ['100'],
            ]);

        $rateLimit = $this->apiResponse->rateLimit();

        $this->assertSame(100, $rateLimit->limit);
        $this->assertSame(99, $rateLimit->remaining);
        $this->assertSame(1600000000, $rateLimit->reset);
        $this->assertSame(100, $rateLimit->retryAfter);
    }

    public function testItConvertsResponseBodyToArrayIfItJson(): void
    {
        $bodyMock = $this->createMock(StreamInterface::class);
        $bodyMock->method('__toString')->willReturn('{"foo": "bar"}');

        $responseMock = $this->createMock(ResponseInterface::class);
        $responseMock->method('getBody')->willReturn($bodyMock);

        $this->apiResponse = $this->getMockForAbstractClass(AbstractApiResponse::class, [$responseMock]);

        $this->assertEquals(['foo' => 'bar'], $this->apiResponse->toArray());
    }
}
