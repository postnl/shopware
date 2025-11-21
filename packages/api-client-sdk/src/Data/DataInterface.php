<?php

namespace Postnl\Sdk\Data;

interface DataInterface
{
    /** @return array<mixed, mixed> */
    public function toArray(): array;

    /** @param array<mixed, mixed> $data */
    public static function fromArray(array $data): self;
}
