<?php

declare(strict_types=1);

namespace Postnl\Sdk\ResponseData;

use InvalidArgumentException;
use Postnl\Sdk\Enums\LabelOutputType;
use Postnl\Sdk\ResponseData\V4\Label;
use RuntimeException;

readonly class LabelContent
{
    public function __construct(
        public Label $label,
    ) {
    }

    /**
     * Save the label content to a file
     *
     * @param string $filepath The path where the label should be saved
     * @return void
     * @throws \RuntimeException If the file cannot be written
     */
    public function saveLabel(string $filepath): void
    {
        // Determine file extension based on output type if not provided
        if (!pathinfo($filepath, PATHINFO_EXTENSION)) {
            $fileExtension = LabelOutputType::tryFrom(strtolower($this->label->outputType));

            if ($fileExtension === null) {
                throw new InvalidArgumentException(
                    'The label output type is not supported: ' . $this->label->outputType
                );
            }

            $filepath .= '.' . $fileExtension->value;
        }

        $content = base64_decode($this->label->content);
        if (empty($content)) {
            throw new RuntimeException('Failed to decode label content');
        }

        $bytesWritten = file_put_contents($filepath, $content);

        if ($bytesWritten === false) {
            throw new RuntimeException(
                sprintf('Failed to write label to file: %s', $filepath)
            );
        }
    }
}
