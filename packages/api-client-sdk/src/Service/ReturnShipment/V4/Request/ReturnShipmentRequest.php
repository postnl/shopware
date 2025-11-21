<?php

declare(strict_types=1);

namespace Postnl\Sdk\Service\ReturnShipment\V4\Request;

use Postnl\Sdk\RequestData\V4\AbstractShipmentRequest;
use Postnl\Sdk\RequestData\V4\ReturnOptions;
use Postnl\Sdk\RequestData\V4\ReturnReceiver;
use Postnl\Sdk\RequestData\V4\ReturnSender;
use Postnl\Sdk\Service\ShipmentDelivery\V4\Request\Receiver;
use Postnl\Sdk\Service\ShipmentDelivery\V4\Request\Sender;

final class ReturnShipmentRequest extends AbstractShipmentRequest
{
    public function withSender(ReturnSender|Sender $sender): self
    {
        $this->data['sender'] = $sender->toArray();

        return $this;
    }

    public function withReceiver(ReturnReceiver|Receiver $receiver): self
    {
        $this->data['receiver'] = $receiver->toArray();

        return $this;
    }

    public static function fromArray(array $data): self
    {
        $builder = new self();
        $builder->applyCommonRequestData($data);

        if (isset($data['sender'])) {
            $builder->withSender(ReturnSender::fromArray($data['sender']));
        }

        if (isset($data['receiver'])) {
            $builder->withReceiver(ReturnReceiver::fromArray($data['receiver']));
        }

        if (isset($data['returnOptions'])) {
            $builder->withReturnOptions(ReturnOptions::fromArray($data['returnOptions']));
        }

        return $builder;
    }
}
