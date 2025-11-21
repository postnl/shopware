<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;
use Postnl\Sdk\Enums\LabelOrientation;
use Postnl\Sdk\Enums\LabelOutputType;
use Postnl\Sdk\Enums\LabelResolution;
use Postnl\Sdk\Enums\PrintMethod;

readonly class LabelSettings implements DataInterface
{
    public function __construct(
        public string $outputType = LabelOutputType::PDF->value,
        public int $resolution = LabelResolution::DPI_200->value,
        public string $orientation = LabelOrientation::Portrait->value,
        // Property $printMethod is applicable to returns endpoint only.
        public ?string $printMethod = null,
    ) {
        if (!LabelOutputType::isValid($outputType)) {
            throw new InvalidArgumentException(sprintf('Invalid outputType: %s', $outputType));
        }

        if (!LabelResolution::isValid($resolution)) {
            throw new InvalidArgumentException(sprintf('Invalid resolution: %s', $resolution));
        }

        if (!LabelOrientation::isValid($orientation)) {
            throw new InvalidArgumentException(sprintf('Invalid orientation: %s', $orientation));
        }

        if ($printMethod !== null && !PrintMethod::isValid($printMethod)) {
            throw new InvalidArgumentException(sprintf('Invalid printMethod: %s', $printMethod));
        }
    }

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): self
    {
        return new self(
            outputType: $data['outputType'] ?? LabelOutputType::PDF->value,
            resolution: $data['resolution'] ?? LabelResolution::DPI_200->value,
            orientation: $data['orientation'] ?? LabelOrientation::Portrait->value,
            printMethod: $data['printMethod'] ?? null,
        );
    }

    /**
     * @inheritDoc
     */
    public function toArray(): array
    {
        return array_filter([
            'outputType'         => $this->outputType,
            'resolution'         => $this->resolution,
            'orientation'        => $this->orientation,
            'printMethod'        => $this->printMethod,
        ], static fn($value) => $value !== null);
    }
}
