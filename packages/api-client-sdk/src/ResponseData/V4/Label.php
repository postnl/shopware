<?php

declare(strict_types=1);

namespace Postnl\Sdk\ResponseData\V4;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;
use Postnl\Sdk\ResponseData\LabelContent;

readonly class Label implements DataInterface
{
    public function __construct(
        public string $content,
        public string $outputType,
        public string $labelType
    ) {
    }

    /**
     * @return array{content: string, outputType: string, labelType: string}
     */
    public function toArray(): array
    {
        return [
            'content'    => $this->content,
            'outputType' => $this->outputType,
            'labelType'  => $this->labelType,
        ];
    }

    /**
     * @param array{content?: string, outputType?: string, labelType?: string} $data
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        return new self(
            content: $data['content'] ?? new InvalidArgumentException('Content type is missing'),
            outputType: $data['outputType'] ?? new InvalidArgumentException('Output type is missing'),
            labelType: $data['labelType'] ?? new InvalidArgumentException('Label type is missing'),
        );
    }

    /**
     * Save the label content to a file
     *
     * @param string $filepath The path where the label should be saved
     * @throws \RuntimeException If the file cannot be written
     * @return void
     */
    public function saveLabelAsFile(string $filepath): void
    {
        (new LabelContent($this))->saveLabel($filepath);
    }
}
