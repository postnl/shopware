<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Data;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

final readonly class BadRequestWithDescriptionData implements DataInterface
{
    public function __construct(public string $description)
    {
    }

    public function toArray(): array
    {
        return [
            'description' => $this->description,
        ];
    }

    /** @param array<string, string> $data */
    public static function fromArray(array $data): self
    {
        $data['errors'] ?? throw new InvalidArgumentException('Missing errors key');

        return new self(
            $data['description'] ?? throw new InvalidArgumentException('Missing description key')
        );
    }
}
