<?php

declare(strict_types=1);

namespace Postnl\Sdk\Client\ResponseComponents;

use InvalidArgumentException;

/**
 * Represents an immutable HTTP header with one or more values.
 * Used internally by ApiResponse for structured header access.
 */
final readonly class HttpHeader
{
    /**
     * @param string $name
     * @param array<string> $values
     */
    public function __construct(
        public string $name,
        public array $values
    ) {
        if (count($values) === 0) {
            throw new InvalidArgumentException('Header must have at least one value');
        }

        if ($values[0] === '') {
            throw new InvalidArgumentException('Header value cannot be empty');
        }
    }

    public function getSingleValue(): string
    {
        return $this->values[0];
    }
}
