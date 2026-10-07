<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\Api\Common\DTO\Request;

use PostNL\Shopware6\Service\PostNL\Api\Common\DTO\DataTransferObject;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\AgeCheck;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\ConfirmationType;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\DeliveryWindow;
use PostNL\Shopware6\Service\PostNL\Api\Common\Enum\MailboxDuration;

class ShipmentOptionsDTO extends DataTransferObject
{
    public function __construct(
        protected string            $productCode,
        protected ?bool             $statedAddressOnly = null,
        protected ?bool             $returnWhenNotHome = null,
        protected ?bool             $adrLq = null,
        protected ?bool             $registered = null,
        protected ?DeliveryWindow   $deliveryWindow = null,
        protected ?MailboxDuration  $mailboxDuration = null,
        protected ?AgeCheck         $ageCheck = null,
        protected ?ConfirmationType $confirmation = null,
        protected ?float            $insuredValue = null,
    ) {}

    public function getProductCode(): string
    {
        return $this->productCode;
    }

    public function setProductCode(string $productCode): void
    {
        $this->productCode = $productCode;
    }

    public function getStatedAddressOnly(): ?bool
    {
        return $this->statedAddressOnly;
    }

    public function setStatedAddressOnly(?bool $statedAddressOnly): void
    {
        $this->statedAddressOnly = $statedAddressOnly;
    }

    public function getReturnWhenNotHome(): ?bool
    {
        return $this->returnWhenNotHome;
    }

    public function setReturnWhenNotHome(?bool $returnWhenNotHome): void
    {
        $this->returnWhenNotHome = $returnWhenNotHome;
    }

    public function getAdrLq(): ?bool
    {
        return $this->adrLq;
    }

    public function setAdrLq(?bool $adrLq): void
    {
        $this->adrLq = $adrLq;
    }

    public function getRegistered(): ?bool
    {
        return $this->registered;
    }

    public function setRegistered(?bool $registered): void
    {
        $this->registered = $registered;
    }

    public function getDeliveryWindow(): ?DeliveryWindow
    {
        return $this->deliveryWindow;
    }

    public function setDeliveryWindow(?DeliveryWindow $deliveryWindow): void
    {
        $this->deliveryWindow = $deliveryWindow;
    }

    public function getMailboxDuration(): ?MailboxDuration
    {
        return $this->mailboxDuration;
    }

    public function setMailboxDuration(?MailboxDuration $mailboxDuration): void
    {
        $this->mailboxDuration = $mailboxDuration;
    }

    public function getAgeCheck(): ?AgeCheck
    {
        return $this->ageCheck;
    }

    public function setAgeCheck(?AgeCheck $ageCheck): void
    {
        $this->ageCheck = $ageCheck;
    }

    public function getConfirmation(): ?ConfirmationType
    {
        return $this->confirmation;
    }

    public function setConfirmation(?ConfirmationType $confirmation): void
    {
        $this->confirmation = $confirmation;
    }

    public function getInsuredValue(): ?float
    {
        return $this->insuredValue;
    }

    public function setInsuredValue(?float $insuredValue): void
    {
        $this->insuredValue = $insuredValue;
    }
}