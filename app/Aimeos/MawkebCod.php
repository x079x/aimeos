<?php
namespace Aimeos\MShop\Service\Provider\Decorator;

/**
 * Cash on Delivery orders are complete as soon as the customer submits checkout.
 *
 * Aimeos' PostPay provider only marks the order as placed (payment "authorized") and
 * reserves stock when the browser reaches the confirmation page. A customer who closes the
 * tab after "buy now" would leave an order the merchant never sees. For the MAWKEB COD
 * service we finish both steps immediately in process(); the confirmation page then finds
 * nothing left to do (Aimeos stock blocking is idempotent via order status records).
 */
class MawkebCod extends Base implements Iface
{
    public function process(\Aimeos\MShop\Order\Item\Iface $order, array $params = []): ?\Aimeos\MShop\Common\Helper\Form\Iface
    {
        if ($this->getServiceItem()->getCode() === 'mawkeb-cod'
            && $order->getId() && $order->getStatusPayment() < \Aimeos\MShop\Order\Item\Base::PAY_PENDING
        ) {
            $order->setStatusPayment(\Aimeos\MShop\Order\Item\Base::PAY_AUTHORIZED);
            $order = $this->save($order);
            \Aimeos\MShop::create($this->context(), 'order')->update($order);
        }
        return parent::process($order, $params);
    }
}
