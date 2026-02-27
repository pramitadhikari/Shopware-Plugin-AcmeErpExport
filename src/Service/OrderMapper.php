<?php declare(strict_types=1);

namespace Acme\ErpExport\Service;

use Shopware\Core\Checkout\Order\OrderEntity;

class OrderMapper
{
    /**
     * Minimal ERP order payload.
     *
     * @return array<string,mixed>
     */
    public function map(OrderEntity $order): array
    {
        $billing = $order->getBillingAddress();
        $customer = $order->getOrderCustomer();

        $items = [];
        foreach ($order->getLineItems() ?? [] as $li) {
            $items[] = [
                'label' => $li->getLabel(),
                'type' => $li->getType(),
                'quantity' => $li->getQuantity(),
                'unitPrice' => $li->getPrice()?->getUnitPrice(),
                'totalPrice' => $li->getPrice()?->getTotalPrice(),
                'referenceId' => $li->getReferencedId(),
                'payload' => $li->getPayload(),
            ];
        }

        return [
            'orderId' => $order->getId(),
            'orderNumber' => $order->getOrderNumber(),
            'orderDateTime' => $order->getOrderDateTime()?->format(DATE_ATOM),
            'currency' => $order->getCurrency()?->getIsoCode(),
            'amountTotal' => $order->getAmountTotal(),
            'amountNet' => $order->getAmountNet(),
            'taxStatus' => $order->getTaxStatus(),
            'customer' => [
                'customerNumber' => $customer?->getCustomerNumber(),
                'email' => $customer?->getEmail(),
                'firstName' => $customer?->getFirstName(),
                'lastName' => $customer?->getLastName(),
            ],
            'billingAddress' => $billing ? [
                'company' => $billing->getCompany(),
                'firstName' => $billing->getFirstName(),
                'lastName' => $billing->getLastName(),
                'street' => $billing->getStreet(),
                'zipcode' => $billing->getZipcode(),
                'city' => $billing->getCity(),
                'countryIso' => $billing->getCountry()?->getIso(),
            ] : null,
            'lineItems' => $items,
        ];
    }
}
