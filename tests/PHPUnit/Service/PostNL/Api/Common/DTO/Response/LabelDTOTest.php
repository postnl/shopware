<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Response;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response\LabelDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;

#[CoversClass(LabelDTO::class)]
#[UsesClass(LabelOutputType::class)]
#[UsesClass(LabelType::class)]
class LabelDTOTest extends TestCase
{
    public function testGettersAndDefaults(): void
    {
        $dto = new LabelDTO(
            barcode: '3S123456',
            content: 'BASE64DATA',
            outputType: LabelOutputType::PDF,
            labelType: LabelType::Label
        );

        $this->assertSame('3S123456', $dto->getBarcode());
        $this->assertSame('BASE64DATA', $dto->getContent());
        $this->assertSame(LabelOutputType::PDF, $dto->getOutputType());
        $this->assertSame(LabelType::Label, $dto->getLabelType());
    }

    public function testOptionalDefaults(): void
    {
        $dto = new LabelDTO(barcode: '3S987654');

        $this->assertSame('3S987654', $dto->getBarcode());
        $this->assertNull($dto->getContent());
        $this->assertNull($dto->getOutputType());
        $this->assertSame(LabelType::Label, $dto->getLabelType());
    }
}
