<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;

#[CoversClass(DataTransferObject::class)]
class DataTransferObjectTest extends TestCase
{
    public function testJsonSerializeReturnsObjectVars(): void
    {
        $dto = new class('foo', 123) extends DataTransferObject {
            public function __construct(
                public string $prop1,
                public int $prop2
            ) {}
        };

        $this->assertSame([
            'prop1' => 'foo',
            'prop2' => 123,
        ], $dto->jsonSerialize());
    }
}
