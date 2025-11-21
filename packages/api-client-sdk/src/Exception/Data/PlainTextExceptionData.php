<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Data;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

final readonly class PlainTextExceptionData implements DataInterface
{
    public function __construct(public string $message)
    {
    }

    public function toArray(): array
    {
        return [
            'message' => $this->message,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self($data['message'] ?? throw new InvalidArgumentException('Missing message'));
    }
}
