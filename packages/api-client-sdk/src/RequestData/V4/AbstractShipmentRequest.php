<?php

declare(strict_types=1);

namespace Postnl\Sdk\RequestData\V4;

use Postnl\Sdk\Enums\ShipmentType;
use Postnl\Sdk\RequestData\Interfaces\RequestPayloadInterface;
use Postnl\Sdk\Service\ShipmentDelivery\V4\Request\Receiver;
use Postnl\Sdk\Service\ShipmentDelivery\V4\Request\Sender;

abstract class AbstractShipmentRequest implements RequestPayloadInterface
{
    /** @var array<string, mixed> */
    protected array $data = [];

    abstract public function withSender(Sender|ReturnSender $sender): self;
    abstract public function withReceiver(Receiver|ReturnReceiver $receiver): self;

    public function withLabelSettings(LabelSettings $labelSettings): self
    {
        $this->data['labelSettings'] = $labelSettings->toArray();

        return $this;
    }

    public function withReturnOptions(ReturnOptions $options): self
    {
        $this->data['returnOptions'] = $options->toArray();

        return $this;
    }

    public function withShipmentType(ShipmentType $shipmentType): self
    {
        $this->data['type'] = $shipmentType->value;

        return $this;
    }

    public function addItem(ShippingItem $item): self
    {
        if (!isset($this->data['items'])) {
            $this->data['items'] = [];
        }

        $this->data['items'][] = $item->toArray();

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * Hydrate common shipment request data into this instance.
     *
     * @param array<string, mixed> $data
     */
    protected function applyCommonRequestData(array $data): void
    {
        if (isset($data['labelSettings'])) {
            $this->withLabelSettings(LabelSettings::fromArray($data['labelSettings']));
        }

        if (isset($data['type'])) {
            $this->withShipmentType(ShipmentType::fromStringOrDefault($data['type']));
        }

        if (isset($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $itemData) {
                $this->addItem(ShippingItem::fromArray($itemData));
            }
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
