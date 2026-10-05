<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\V2\SDK\Extension\PostcodeCheck\Entity\Request;

use Firstred\PostNL\Attribute\SerializableProperty;
use Firstred\PostNL\Entity\AbstractEntity;

class PostalCode extends AbstractEntity
{
    /** @var string|null $postalCode */
    #[SerializableProperty(type: 'string')]
    protected ?string $postalCode = null;

    /** @var string|null $houseNumber */
    #[SerializableProperty(type: 'string')]
    protected ?string $houseNumber = null;

    /** @var string|null $houseNumberAddition */
    #[SerializableProperty(type: 'string')]
    protected ?string $houseNumberAddition = null;

    /**
     * @param string|null $postalCode
     * @param string|null $houseNumber
     * @param string|null $houseNumberAddition
     */
    public function __construct(?string $postalCode = null, ?string $houseNumber = null, ?string $houseNumberAddition = null)
    {
        parent::__construct();

        $this->setPostalCode($postalCode);
        $this->setHouseNumber($houseNumber);
        $this->setHouseNumberAddition($houseNumberAddition);
    }

    public function getPostalCode(): ?string
    {
        return $this->postalCode;
    }

    public function setPostalCode(?string $postalCode): void
    {
        $this->postalCode = $postalCode;
    }

    public function getHouseNumber(): ?string
    {
        return $this->houseNumber;
    }

    public function setHouseNumber(?string $houseNumber): void
    {
        $this->houseNumber = $houseNumber;
    }

    public function getHouseNumberAddition(): ?string
    {
        return $this->houseNumberAddition;
    }

    public function setHouseNumberAddition(?string $houseNumberAddition): void
    {
        $this->houseNumberAddition = $houseNumberAddition;
    }


    /**
     * This method returns a unique cache key for every unique cacheable request as defined by PSR-6.
     *
     * @see https://www.php-fig.org/psr/psr-6/#definitions
     *
     * @return string
     */
    public function getCacheKey(): string
    {
        $cacheKey = "PostalCode.{$this->getPostalCode()}.{$this->getHouseNumber()}";

        $addition = $this->getHouseNumberAddition();

        if(!empty($addition)) {
            $cacheKey .= ".{$addition}";
        }

        return hash(
            algo: 'xxh128',
            data: $cacheKey,
        );
    }
}
