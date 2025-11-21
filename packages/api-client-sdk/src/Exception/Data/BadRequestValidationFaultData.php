<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Data;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

final readonly class BadRequestValidationFaultData implements DataInterface
{
    /** @param iterable<ValidationError> $validationErrors */
    public function __construct(public iterable $validationErrors)
    {
    }

    /**
     * @return array<int<0, max>, array<string, mixed>>
     */
    public function toArray(): array
    {
        $array = [];

        foreach ($this->validationErrors as $validationError) {
            $array[] = $validationError->toArray();
        }

        return $array;
    }

    public static function fromArray(array $data): self
    {
        $errorCollection = [];

        $data['errors'] ?? throw new InvalidArgumentException('Missing errors key');

        foreach ($data['errors'] as $error) {
            $errorCollection[] = ValidationError::fromArray($error);
        }

        return new self($errorCollection);
    }
}
