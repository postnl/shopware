<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\SustainabilityDTO;

#[CoversClass(SustainabilityDTO::class)]
class SustainabilityDTOTest extends TestCase
{
    public function testGetters(): void
    {
        $dto = new SustainabilityDTO('01', 'High sustainability');

        $this->assertSame('01', $dto->getCode());
        $this->assertSame('High sustainability', $dto->getDescription());
    }
}
