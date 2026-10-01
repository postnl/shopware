<?php

declare(strict_types=1);

namespace PostNL\Shopware6\PHPUnit\Service\PostNL\Api\Common\DTO\Request;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request\LabelSettingsDTO;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOrientation;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelPosition;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelResolution;

#[CoversClass(LabelSettingsDTO::class)]
#[UsesClass(LabelOrientation::class)]
#[UsesClass(LabelOutputType::class)]
#[UsesClass(LabelPosition::class)]
#[UsesClass(LabelResolution::class)]
class LabelSettingsDTOTest extends TestCase
{
    public function testDefaults(): void
    {
        $settings = new LabelSettingsDTO();

        $this->assertSame(LabelOutputType::PDF, $settings->getLabelType());
        $this->assertNull($settings->getLabelResolution());
        $this->assertSame(LabelOrientation::Landscape, $settings->getLabelOrientation());
        $this->assertFalse($settings->isMergeLabels());
        $this->assertNull($settings->getLabelPosition());
    }

    public function testGettersAndSetters(): void
    {
        $settings = new LabelSettingsDTO(
            labelOrientation: LabelOrientation::Portrait,
            labelType: LabelOutputType::GIF,
            labelResolution: LabelResolution::DPI_300,
            labelPosition: LabelPosition::TopRight,
            mergeLabels: true
        );

        $this->assertSame(LabelOutputType::GIF, $settings->getLabelType());
        $this->assertSame(LabelResolution::DPI_300, $settings->getLabelResolution());
        $this->assertSame(LabelOrientation::Portrait, $settings->getLabelOrientation());
        $this->assertTrue($settings->isMergeLabels());
        $this->assertSame(LabelPosition::TopRight, $settings->getLabelPosition());

        $settings->setLabelType(LabelOutputType::ZPL);
        $settings->setLabelResolution(LabelResolution::DPI_600);
        $settings->setLabelOrientation(LabelOrientation::Landscape);
        $settings->setMergeLabels(true);
        $settings->setLabelPosition(LabelPosition::BottomLeft);

        $this->assertSame(LabelOutputType::ZPL, $settings->getLabelType());
        $this->assertSame(LabelResolution::DPI_600, $settings->getLabelResolution());
        $this->assertSame(LabelOrientation::Landscape, $settings->getLabelOrientation());
        $this->assertTrue($settings->isMergeLabels());
        $this->assertSame(LabelPosition::BottomLeft, $settings->getLabelPosition());

        $settings->setMergeLabels(false);
        $this->assertNull($settings->getLabelPosition());
    }

    public function testResolutionMatchingForNonPdf(): void
    {
        $settings = new LabelSettingsDTO(
            labelOrientation: LabelOrientation::Landscape,
            labelType: LabelOutputType::JPG,
            labelResolution: null
        );

        $this->assertSame(LabelResolution::DPI_200, $settings->getLabelResolution());
    }

    public function testLabelPositionMatching(): void
    {
        $settings = new LabelSettingsDTO(
            labelPosition: null,
            mergeLabels: true
        );

        $this->assertSame(LabelPosition::TopLeft, $settings->getLabelPosition());
    }
}
