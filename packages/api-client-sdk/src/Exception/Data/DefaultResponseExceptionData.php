<?php

declare(strict_types=1);

namespace Postnl\Sdk\Exception\Data;

use InvalidArgumentException;
use Postnl\Sdk\Data\DataInterface;

final readonly class DefaultResponseExceptionData implements DataInterface
{
    public function __construct(
        public string $message,
        public int $httpStatusCode
    ) {
    }

    public function toArray(): array
    {
        return [
            'message'          => $this->message,
            'http_status_code' => $this->httpStatusCode,
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return DefaultResponseExceptionData
     * @throws InvalidArgumentException
     */
    public static function fromArray(array $data): self
    {
        return new self(
            message: $data['message'] ?? throw new InvalidArgumentException('Missing message'),
            httpStatusCode: $data['http_status_code'] ?? throw new InvalidArgumentException('Missing httpStatusCode'),
        );
    }
}
