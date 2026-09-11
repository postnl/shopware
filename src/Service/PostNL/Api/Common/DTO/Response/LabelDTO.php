<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelOutputType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\LabelType;

class LabelDTO extends DataTransferObject
{
    public function __construct(
        protected ?string $barcode = null,
        protected ?string $content = null,
        protected ?LabelOutputType $outputType = null,
        protected LabelType $labelType = LabelType::Label,
    ) {}

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function getBarcode(): ?string
    {
        return $this->barcode;
    }

    public function getOutputType(): ?LabelOutputType
    {
        return $this->outputType;
    }

    public function getLabelType(): LabelType
    {
        return $this->labelType;
    }
}