<?php

declare(strict_types=1);

namespace Postnl\Sdk\Logger\Redaction;

use Postnl\Sdk\Enums\SensitiveField;

final class RedactionLogConfiguration implements RedactionConfigurationInterface
{
    /**
     * @var array<class-string<ParameterRedactorInterface>, ParameterRedactorInterface>
     */
    private static array $strategyInstances = [];

    /** @var array<string, class-string<ParameterRedactorInterface>> */
    private array $denyKeysMap;

    /**
     * @param array<string, class-string<ParameterRedactorInterface>>|null $denyKeysMap
     */
    public function __construct(?array $denyKeysMap = null)
    {
        $this->denyKeysMap = array_change_key_case($denyKeysMap ?: $this->getDefaultDenyKeys());
    }

    public function getRedactionStrategy(string $key): ?ParameterRedactorInterface
    {
        $normalizedKey = strtolower($key);
        $classPath = $this->denyKeysMap[$normalizedKey] ?? null;

        if ($classPath === null) {
            return null;
        }

        if (!isset(self::$strategyInstances[$classPath])) {
            self::$strategyInstances[$classPath] = new $classPath();
        }

        return self::$strategyInstances[$classPath];
    }

    public function shouldRedact(string $key): bool
    {
        return $this->getRedactionStrategy($key) !== null;
    }

    /**
     * @return array<string, class-string<ParameterRedactorInterface>>
     */
    private function getDefaultDenyKeys(): array
    {
        $denyKeys = [];

        foreach (SensitiveField::cases() as $field) {
            $denyKeys[$field->value] = $field->getRedactorClass();
        }

        return $denyKeys;
    }
}
