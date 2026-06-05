<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNLNew\Common\DTO;

use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelOrientation;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelPageSize;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelPosition;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelResolution;
use PostNL\Shopware6\Service\PostNLNew\Common\Enum\LabelType;
use Shopware\Core\Framework\Struct\Struct;

class LabelSettingsDTO extends Struct
{
    public function __construct(
        protected LabelOrientation $labelOrientation = LabelOrientation::Landscape,
        protected LabelType        $labelType = LabelType::PDF,
        protected ?LabelResolution $labelResolution = null,
        protected ?LabelPosition   $labelPosition = null,
        protected bool             $mergeLabels = false,
    ) {}

    public function getLabelOrientation(): LabelOrientation
    {
        return $this->labelOrientation;
    }

    public function setLabelOrientation(LabelOrientation $labelOrientation): void
    {
        $this->labelOrientation = $labelOrientation;
    }

    public function getLabelType(): LabelType
    {
        return $this->labelType;
    }

    public function setLabelType(LabelType $labelType): void
    {
        $this->labelType = $labelType;
    }

    public function getLabelResolution(): ?LabelResolution
    {
        return match($this->labelType) {
            LabelType::GIF, LabelType::JPG, LabelType::PNG, LabelType::ZPL => $this->labelResolution ?? LabelResolution::DPI_200,
            default => null,
        };
    }

    public function setLabelResolution(?LabelResolution $labelResolution): void
    {
        $this->labelResolution = $labelResolution;
    }

    public function getLabelPosition(): ?LabelPosition
    {
        return match($this->isMergeLabels()) {
            true => $this->labelPosition ?? LabelPosition::TOP_LEFT,
            default => null,
        };
    }

    public function setLabelPosition(?LabelPosition $labelPosition): void
    {
        $this->labelPosition = $labelPosition;
    }

    public function isMergeLabels(): bool
    {
        return $this->mergeLabels;
    }

    public function setMergeLabels(bool $mergeLabels): void
    {
        $this->mergeLabels = $mergeLabels;
    }
}