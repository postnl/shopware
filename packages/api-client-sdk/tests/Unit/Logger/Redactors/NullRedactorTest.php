<?php

declare(strict_types=1);

namespace Tests\Unit\Logger\Redactors;

use Postnl\Sdk\Logger\Redactors\NullRedactor;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UriInterface;
use RuntimeException;
use Tests\Feature\AbstractTestCase;

class NullRedactorTest extends AbstractTestCase
{
    private NullRedactor $redactor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->redactor = new NullRedactor();
    }

    public function testRedactHeadersReturnsSameArray(): void
    {
        $headers = [
            'Content-Type' => ['application/json'],
            'X-Test'       => ['testvalue']
        ];

        $result = $this->redactor->redactHeaders($headers);

        $this->assertSame($headers, $result);
    }

    public function testRedactUriReturnsSameString(): void
    {
        $uriMock = $this->createMock(UriInterface::class);
        $uriMock->method('__toString')->willReturn('https://example.com/test');

        $result = $this->redactor->redactUri($uriMock);
        $this->assertSame('https://example.com/test', $result);
    }

    public function testRedactBodyReturnsSameString(): void
    {
        $bodyMock = $this->createMock(StreamInterface::class);
        $bodyMock->method('__toString')->willReturn('Body content');

        $result = $this->redactor->redactBody($bodyMock);
        $this->assertSame('Body content', $result);
    }

    public function testRedactExceptionReturnsExpectedArray(): void
    {
        $exception = new RuntimeException('This is a test exception message', 404);

        $result = $this->redactor->redactException($exception);

        $this->assertSame(RuntimeException::class, $result['type']);
        $this->assertSame(404, $result['code']);
        $this->assertSame('This is a test exception message', $result['message']);
    }

    public function testRedactExceptionTruncatesLongMessage(): void
    {
        $longMessage = str_repeat('A', 501);
        $exception = new RuntimeException($longMessage, 500);

        $result = $this->redactor->redactException($exception);

        $this->assertSame(500, $result['code']);
        $this->assertSame(500, mb_strlen($result['message']));
        $this->assertSame(str_repeat('A', 500), $result['message']);
    }
}
