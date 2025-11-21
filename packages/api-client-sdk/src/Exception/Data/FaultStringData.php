<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Data;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

final readonly class FaultStringData implements DataInterface
{
    /**
     * @param string $faultString
     * @param array<string, string> $detail
     */
    public function __construct(
        public string $faultString,
        public array $detail
    ) {
    }


    public function toArray(): array
    {
        return [
            'faultString' => $this->faultString,
            'detail'      => $this->detail,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return static
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        return new self(
            faultString: $data['faultstring'] ?? throw new InvalidArgumentException('Missing faultString'),
            detail: $data['detail'] ?? throw new InvalidArgumentException('Missing detail record'),
        );
    }
}
