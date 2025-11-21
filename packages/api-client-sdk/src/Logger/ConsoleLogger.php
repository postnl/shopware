<?php

declare(strict_types=1);

namespace Postnl\Sdk\Logger;

use InvalidArgumentException;
use Postnl\Sdk\Enums\LoggerLevel;
use Psr\Log\AbstractLogger;

final class ConsoleLogger extends AbstractLogger
{
    private const RESET = "\033[0m";

    private const TIME_FORMAT = 'Y-m-d H:i:s';

    /**
     * @var resource
     */
    private $stream;

    /**
     * @param resource $stream
     */
    public function __construct($stream = null)
    {
        $this->stream = $stream ?? STDOUT;
    }

    /**
     * @inheritDoc
     * @throws \JsonException
     */
    public function log($level, $message, array $context = []): void
    {
        $enumLevel = LoggerLevel::tryFrom(strtolower((string) $level));

        if ($enumLevel === null) {
            throw new InvalidArgumentException("Invalid LogLevel: $level");
        }

        $color = $enumLevel->color();
        $reset = self::RESET;

        $timestamp = date(self::TIME_FORMAT);
        $contextStr = $this->interpolate($message, $context);

        fwrite(
            $this->stream,
            sprintf("[%s] %s%s%s: %s\n", $timestamp, $color, strtoupper($level), $reset, $contextStr)
        );
    }

    /**
     * @param string $message
     * @param array $context
     * @return string
     * @throws \JsonException
     */
    private function interpolate(string $message, array $context): string
    {
        // Replace {placeholders} with context values:
        // $logger->info('Request {method} {uri}', ['method' => 'GET', 'uri' => '/shipments']);
        // => [2025-07-31 12:00:00] INFO: Request GET /shipments
        $replacements = [];

        foreach ($context as $key => $value) {
            if (is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))) {
                $replacements['{' . $key . '}'] = (string) $value;
            } else {
                $replacements['{' . $key . '}'] = json_encode($value, JSON_THROW_ON_ERROR);
            }
        }

        return strtr($message, $replacements);
    }
}
