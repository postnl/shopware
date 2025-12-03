<?php

declare(strict_types=1);

namespace PostNL\Shopware6\Service\PostNL\V4;

use PostNL\Shopware6\Service\PostNL\AbstractShipmentService;
use PostNL\Shopware6\Service\PostNL\Label\MergedLabelResponse;
use PostNL\Shopware6\Service\PostNL\LabelService;
use PostNL\Shopware6\Service\PostNL\V4\Factory\ApiFactory;
use Shopware\Core\Checkout\Order\OrderCollection;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;

class ShipmentService extends AbstractShipmentService
{
    public function __construct(
        protected AbstractShipmentService $decorated,
        protected ApiFactory              $apiFactory,
        LabelService                      $labelService
    )
    {
        parent::__construct($labelService);
    }

    public function getDecorated(): AbstractShipmentService
    {
        return $this->decorated;
    }

    public function generateBarcodesForOrders(OrderCollection $orders, Context $context): array
    {
        return $this->getDecorated()->generateBarcodesForOrders($orders, $context);
    }

    public function shipOrder(OrderEntity $order, bool $confirm, Context $context): array
    {
        return $this->getDecorated()->shipOrder($order, $confirm, $context);
    }

    public function shipOrders(OrderCollection $orders, bool $confirm, Context $context): MergedLabelResponse
    {
        return $this->getDecorated()->shipOrders($orders, $confirm, $context);
    }
}