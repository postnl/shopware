<?php

namespace Tests\Unit\Exception\Client\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Postnl\Sdk\Exception\Data\DefaultResponseExceptionData;

class ClientResponseExceptionDataTest extends TestCase
{
    /** @return array<int, array<int, array<string, int|string>>> */
    public static function arrayValuesDataProvider(): array
    {
        return [
            [['message' => 'foo']],
            [['http_status_code' => 200]],
        ];
    }

    public function testItCreatesFromArrayAndToArray(): void
    {
        $clientResponseExceptionData = DefaultResponseExceptionData::fromArray([
            'message' => 'foo',
            'http_status_code' => 200,
        ]);

        $this->assertEquals('foo', $clientResponseExceptionData->message);
        $this->assertEquals(200, $clientResponseExceptionData->httpStatusCode);

        $this->assertEquals([
            'message' => 'foo',
            'http_status_code' => 200,
        ], $clientResponseExceptionData->toArray());
    }

    /** @param array<string, int|string> $data */
    #[DataProvider('arrayValuesDataProvider')]
    public function testItFailsIfOneOfArrayParamsIsMissing(array $data): void
    {
        $this->expectException(\InvalidArgumentException::class);

        DefaultResponseExceptionData::fromArray($data);
    }
}
