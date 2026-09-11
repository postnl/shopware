<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOrientation;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelPosition;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelResolution;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;

class LabelSettingsDTO extends DataTransferObject
{
    public function __construct(
        protected LabelOrientation $labelOrientation = LabelOrientation::Landscape,
        protected LabelOutputType  $labelType = LabelOutputType::PDF,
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

    public function getLabelType(): LabelOutputType
    {
        return $this->labelType;
    }

    public function setLabelType(LabelOutputType $labelType): void
    {
        $this->labelType = $labelType;
    }

    public function getLabelResolution(): ?LabelResolution
    {
        return match ($this->labelType) {
            LabelOutputType::GIF, LabelOutputType::JPG, LabelOutputType::PNG, LabelOutputType::ZPL => $this->labelResolution ?? LabelResolution::DPI_200,
            default => null,
        };
    }

    public function setLabelResolution(?LabelResolution $labelResolution): void
    {
        $this->labelResolution = $labelResolution;
    }

    public function getLabelPosition(): ?LabelPosition
    {
        return match ($this->isMergeLabels()) {
            true => $this->labelPosition ?? LabelPosition::TopLeft,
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