<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Response;

class SustainabilityDTO
{
    public function __construct(
        protected string $code,
        protected string $description,
    ) {}

    public function getCode(): string
    {
        return $this->code;
    }

    public function getDescription(): string
    {
        return $this->description;
    }
}