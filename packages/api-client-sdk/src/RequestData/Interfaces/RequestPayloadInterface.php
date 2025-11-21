<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\Interfaces;

use JsonSerializable;

interface RequestPayloadInterface extends JsonSerializable
{
    /** @return array<mixed, mixed> */
    public function toArray(): array;

    /** @param array<mixed, mixed> $data */
    public static function fromArray(array $data): self;
}
