<?php

declare(strict_types=1);

namespace Tests\Feature\Logger;

use Tests\Feature\AbstractTestCase;
use InvalidArgumentException;
use Postnl\Sdk\Enums\HttpMethod;
use Postnl\Sdk\Enums\LoggerLevel;
use Postnl\Sdk\Logger\ConsoleLogger;

class ConsoleLoggerTest extends AbstractTestCase
{
    public function testLogsInfoMessage(): void
    {
        $stream = fopen('php://memory', 'wb+');
        $logger = new ConsoleLogger($stream);

        $logger->info('Request {method} {uri}', [
            'method' => HttpMethod::GET->value,
            'uri'    => '/shipments',
        ]);

        rewind($stream);
        $output = stream_get_contents($stream);

        $this->assertStringContainsString('INFO', $output);
        $this->assertStringContainsString('Request GET /shipments', $output);
    }

    /**
     * @throws \JsonException
     */
    public function testThrowsInvalidExceptionOnInvalidLevel(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $logger = new ConsoleLogger();
        $logger->log('invalid-logger-level', 'test');
    }

    /**
     * @dataProvider logLevelsProvider
     * @throws \JsonException
     */
    public function testLogsAllLevels(string $level): void
    {
        $stream = fopen('php://memory', 'wb+');
        $logger = new ConsoleLogger($stream);

        $logger->log(LoggerLevel::tryFrom($level)?->value, 'Message {level}', ['level' => $level]);

        rewind($stream);
        $output = stream_get_contents($stream);

        $this->assertStringContainsString(strtoupper($level), $output);
        $this->assertStringContainsString("Message $level", $output);
    }

    /**
     * @return array<int, array{0: string}>
     */
    public static function logLevelsProvider(): array
    {
        return [
            ['debug'],
            ['info'],
            ['notice'],
            ['warning'],
            ['error'],
            ['critical'],
            ['alert'],
            ['emergency'],
        ];
    }
}
