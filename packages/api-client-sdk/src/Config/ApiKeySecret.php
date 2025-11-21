<?php

declare(strict_types=1);

namespace Postnl\Sdk\Config;

use InvalidArgumentException;
use LogicException;

/**
 * Immutable wrapper around a sensitive string.
 *
 * - Cannot be echoed, dumped, or serialized accidentally.
 * - Must be explicitly "revealed" to access the underlying value.
 */
final readonly class ApiKeySecret
{
    public const REDACT_PLACEHOLDER = '***redacted***';

    public function __construct(#[\SensitiveParameter] private string $value)
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException('Secret must not be empty.');
        }
    }

    /**
     * Access the raw value (use only in auth layers).
     */
    public function getApiKey(): string
    {
        return $this->value;
    }

    /**
     * Prevent accidental stringification (e.g. echo $secret).
     */
    public function __toString(): string
    {
        return self::REDACT_PLACEHOLDER;
    }

    /**
     * Prevent var_dump() from exposing sensitive data.
     */
    public function __debugInfo(): array
    {
        return ['value' => self::REDACT_PLACEHOLDER];
    }

    /**
     * Prevent serialization (accidental leaks).
     */
    public function __serialize(): array
    {
        return [];
    }

    /**
     * Prevent evaluating of var_export() to generate code that can be eval()'d to re-create the object..
     *
     * @phpstan-param array<string,mixed> $props
     */
    public static function __set_state(array $props): self
    {
        throw new LogicException('Exporting a Secret is not allowed.');
    }
}
