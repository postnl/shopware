<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Data;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

final readonly class ValidationError implements DataInterface
{
    public function __construct(
        public string $propertyName,
        public string $errorMessage
    ) {
    }

    public function toArray(): array
    {
        return [
            'propertyName' => $this->propertyName,
            'errorMessage' => $this->errorMessage,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            propertyName: $data['propertyName'] ?? throw new InvalidArgumentException('Missing propertyName'),
            errorMessage: $data['errorMessage'] ?? throw new InvalidArgumentException('Missing errorMessage'),
        );
    }
}
