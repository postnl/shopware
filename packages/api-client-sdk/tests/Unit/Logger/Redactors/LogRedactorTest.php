<?php

declare(strict_types=1);

namespace Tests\Unit\Logger\Redactors;

use GuzzleHttp\Psr7\Utils;
use Postnl\Sdk\Enums\HttpHeader;
use Postnl\Sdk\Logger\Redaction\Strategies\FullMaskRedactor;
use Postnl\Sdk\Logger\Redactors\LogRedactor;
use Psr\Http\Message\UriInterface;
use RuntimeException;
use Tests\Feature\AbstractTestCase;

class LogRedactorTest extends AbstractTestCase
{
    private LogRedactor $redactor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->redactor = new LogRedactor();
    }

    public function testNoHeadersToRedact(): void
    {
        $expectedHeaders = [
            'X-Custom'     => ['CustomValue'],
            'Content-Type' => [HttpHeader::CONTENT_TYPE->commonValue()],
        ];

        $this->assertSame($expectedHeaders, $this->redactor->redactHeaders($expectedHeaders));
    }

    public function testFullMaskRedactorIsApplied(): void
    {
        $sensitiveFields = [
            'password' => ['supersecret123'],
        ];

        $result = $this->redactor->redactHeaders($sensitiveFields);

        $this->assertSame(
            ['password' => [FullMaskRedactor::MASK_VALUE]],
            $result
        );
    }

    public function testPartialMaskRedactorIsApplied(): void
    {
        $sensitiveFields = [
            'apikey' => ['abcdefghijklmno'],
        ];

        $result = $this->redactor->redactHeaders($sensitiveFields);

        $this->assertSame(
            ['apikey' => ['abcd*******lmno']],
            $result
        );
    }

    public function testOmittedLabelRedactorIsApplied(): void
    {
        $sensitiveFields = [
            'customerCode' => ['secret-code'],
        ];

        $result = $this->redactor->redactHeaders($sensitiveFields);

        $this->assertSame(
            ['customerCode' => [FullMaskRedactor::MASK_VALUE]],
            $result
        );
    }

    public function testRedactsUriWithSensitiveQueryParams(): void
    {
        $uriMock = $this->createMock(UriInterface::class);
        $uriMock->method('getQuery')->willReturn('token=abc&user=john');

        $newUriMock = $this->createMock(UriInterface::class);
        $newUriMock->method('__toString')->willReturn('https://example.com/path?token=***&user=john');
        $uriMock->method('withQuery')->willReturn($newUriMock);

        $result = $this->redactor->redactUri($uriMock);

        $this->assertSame('https://example.com/path?token=***&user=john', $result);
    }

    public function testRedactUriReturnsOriginalWhenNoQuery(): void
    {
        $uriMock = $this->createMock(UriInterface::class);
        $uriMock->method('getQuery')->willReturn('');
        $uriMock->method('__toString')->willReturn('https://example.com/path');

        $result = $this->redactor->redactUri($uriMock);

        $this->assertSame('https://example.com/path', $result);
    }

    /**
     * @throws \JsonException
     */
    public function testRedactBodyWithJson(): void
    {
        $stream = Utils::streamFor(json_encode([
            'password' => 'supersecret',
            'apikey'   => 'abcdef123456',
            'note'     => 'public information',
        ], JSON_THROW_ON_ERROR));

        $redactedBody = $this->redactor->redactBody($stream);

        $this->assertSame(
            json_encode([
                'password' => FullMaskRedactor::MASK_VALUE,
                'apikey'   => 'abcd****3456',
                'note'     => 'public information',
            ], JSON_THROW_ON_ERROR),
            $redactedBody
        );
    }

    public function testRedactBodyReturnsPlaceholderOnInvalidJson(): void
    {
        $invalidJson = 'this is not json';
        $stream = Utils::streamFor($invalidJson);

        $result = $this->redactor->redactBody($stream);

        $this->assertSame('[Non-JSON body omitted]', $result);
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
