<?php

declare(strict_types=1);

namespace Tests\Unit\Client\ResponseComponents;

use Postnl\Sdk\Enums\HttpHeader as HttpHeaderEnum;
use Tests\Feature\AbstractTestCase;
use Postnl\Sdk\Client\ResponseComponents\HttpHeader;

class HttpHeaderTest extends AbstractTestCase
{
    public function testItSuccessFullyCreatesHttpHeader(): void
    {
        $headerValues = [HttpHeaderEnum::CONTENT_TYPE->commonValue()];

        $httpHeader = new HttpHeader('Content-Type', $headerValues);

        $this->assertSame(HttpHeaderEnum::CONTENT_TYPE->commonValue(), $httpHeader->getSingleValue());
    }

    public function testItThrowsExceptionWhenValuesIsEmpty(): void
    {
        $headerValues = [];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Header must have at least one value');

        new HttpHeader('Content-Type', $headerValues);
    }

    public function testItThrowsExceptionWhenValueIsEmpty(): void
    {
        $headerValues = [''];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Header value cannot be empty');

        new HttpHeader('Content-Type', $headerValues);
    }
}
