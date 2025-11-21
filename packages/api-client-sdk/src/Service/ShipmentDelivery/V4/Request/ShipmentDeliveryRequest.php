<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ShipmentDelivery\V4\Request;

use Postnl\Sdk\RequestData\V4\AbstractShipmentRequest;
use Postnl\Sdk\RequestData\V4\ReturnReceiver;
use Postnl\Sdk\RequestData\V4\ReturnSender;

final class ShipmentDeliveryRequest extends AbstractShipmentRequest
{
    public function withSender(Sender|ReturnSender $sender): self
    {
        $this->data['sender'] = $sender->toArray();

        return $this;
    }

    public function withReceiver(Receiver|ReturnReceiver $receiver): self
    {
        $this->data['receiver'] = $receiver->toArray();

        return $this;
    }

    /**
     * @inheritDoc
     */
    public static function fromArray(array $data): self
    {
        $builder = new self();
        $builder->applyCommonRequestData($data);

        if (isset($data['sender'])) {
            $builder->withSender(Sender::fromArray($data['sender']));
        }

        if (isset($data['receiver'])) {
            $builder->withReceiver(Receiver::fromArray($data['receiver']));
        }

        return $builder;
    }
}
