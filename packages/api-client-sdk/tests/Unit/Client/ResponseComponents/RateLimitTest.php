<?php

declare(strict_types=1);

namespace Tests\Unit\Client\ResponseComponents;

use Postnl\Sdk\Enums\HttpHeader as HttpHeaderEnum;
use Tests\Feature\AbstractTestCase;
use Postnl\Sdk\Client\ResponseComponents\HttpHeader;
use Postnl\Sdk\Client\ResponseComponents\RateLimit;

class RateLimitTest extends AbstractTestCase
{
    public function testItCreatesEmptyRateLimitObject(): void
    {
        $items = [];

        $rateLimit = RateLimit::createFromHeaders($items);

        $this->assertNull($rateLimit->limit);
        $this->assertNull($rateLimit->remaining);
        $this->assertNull($rateLimit->reset);
        $this->assertNull($rateLimit->retryAfter);
    }

    public function testItCreatesRateLimitObjectWithLimitField(): void
    {
        $items = [new HttpHeader('X-RateLimit-Limit', ['100'])];

        $rateLimit = RateLimit::createFromHeaders($items);

        $this->assertSame(100, $rateLimit->limit);
    }

    public function testItSkipsHeaderCheckIfIsNotSupportedInstance(): void
    {
        $items = [new HttpHeader('X-RateLimit-Limit', ['100']), '123'];

        $rateLimit = RateLimit::createFromHeaders($items);

        $this->assertSame(100, $rateLimit->limit);
    }

    public function testItSkipsHeaderCheckIfHeaderNotSupported(): void
    {
        $items = [
            new HttpHeader('X-RateLimit-Limit', ['100']),
            new HttpHeader('Content-Type', [HttpHeaderEnum::CONTENT_TYPE->commonValue()]),
        ];

        $rateLimit = RateLimit::createFromHeaders($items);

        $this->assertSame(100, $rateLimit->limit);
    }
}
