<?php

declare(strict_types=1);

namespace Postnl\Sdk\Logger\Redaction;

interface RedactionConfigurationInterface
{
    /**
     * Get a specific redaction strategy for a given key
     *
     * @param string $key The key to check (case-insensitive)
     * @return ParameterRedactorInterface|null
     */
    public function getRedactionStrategy(string $key): ?ParameterRedactorInterface;

    /**
     * Check if a key should be redacted
     *
     * @param string $key The key to check (case-insensitive)
     */
    public function shouldRedact(string $key): bool;
}
