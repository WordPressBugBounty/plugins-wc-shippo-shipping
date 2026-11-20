<?php

/**
 * This program is free software: you can redistribute it and/or modify it
 * under the terms of the GNU General Public License, version 2, as published by
 * the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 *
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

namespace OneTeamSoftware\ShippingCarrier\Shippo\Type;

use DmitryRechkin\Converters\EmptyToNull\EmptyToNull;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\OrderPayload as TypeOrderPayload;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Item;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Weight;
use OneTeamSoftware\ShippingCarrier\Shippo\Type\Builder\AddressBuilder;

class OrderPayload
{
	/**
	 * @var TypeOrderPayload
	 */
	private TypeOrderPayload $orderPayload;

	/**
	 * @var AddressBuilder
	 */
	private AddressBuilder $addressBuilder;

	/**
	 * @var EmptyToNull
	 */
	private EmptyToNull $emptyToNull;

	/**
	 * constructor
	 *
	 * @param TypeOrderPayload $orderPayload
	 */
	public function __construct(TypeOrderPayload $orderPayload)
	{
		$this->orderPayload = $orderPayload;
		$this->addressBuilder = new AddressBuilder();
		$this->emptyToNull = new EmptyToNull();
	}

	/**
	 * returns origin address
	 *
	 * @return array
	 */
	public function getAddressFrom(): array
	{
		return $this->addressBuilder->build($this->orderPayload->getOrigin());
	}

	/**
	 * returns destination address
	 *
	 * @return array
	 */
	public function getAddressTo(): array
	{
		return $this->addressBuilder->build($this->orderPayload->getDestination());
	}

	/**
	 * returns service name
	 *
	 * @return string
	 */
	public function getServiceName(): string
	{
		return $this->orderPayload->getServiceName();
	}

	/**
	 * returns order number
	 *
	 * @return string
	 */
	public function getOrderNumber(): string
	{
		return $this->orderPayload->getOrderNumber();
	}

	/**
	 * returns order status
	 *
	 * @return string
	 */
	public function getOrderStatus(): string
	{
		return $this->orderPayload->getOrderStatus();
	}

	/**
	 * returns when order has been created
	 *
	 * @return string
	 */
	public function getPlacedAt(): string
	{
		return $this->orderPayload->getOrderCreatedAt();
	}

	/**
	 * returns order line items
	 *
	 * @return array
	 */
	public function getLineItems(): array
	{
		$orderItems = [];

		$items = $this->orderPayload->getOrderItems();
		foreach ($items as $item) {
			$orderItems[] = $this->getLineItem($item);
		}

		return $orderItems;
	}

	/**
	 * returns order total
	 *
	 * @return float
	 */
	public function getTotalPrice(): float
	{
		return round($this->orderPayload->getOrderTotal() + $this->orderPayload->getOrderTotalTax(), 2);
	}

	/**
	 * returns order total tax
	 *
	 * @return float
	 */
	public function getTotalTax(): float
	{
		return round($this->orderPayload->getOrderTotalTax(), 2);
	}

	/**
	 * returns shipping total
	 *
	 * @return float
	 */
	public function getShippingCost(): float
	{
		return round($this->orderPayload->getOrderShippingTotal(), 2);
	}

	/**
	 * returns shipping cost currency
	 *
	 * @return string
	 */
	public function getCurrency(): string
	{
		return $this->orderPayload->getCurrency();
	}

	/**
	 * returns order customer notes
	 *
	 * @return string
	 */
	public function getNotes(): string
	{
		return $this->orderPayload->getOrderCustomerNotes();
	}

	/**
	 * returns next url
	 *
	 * @return string
	 */
	public function getNext(): string
	{
		return $this->orderPayload->getPayload()->get('next', '');
	}

	/**
	 * returns order weight
	 *
	 * @return Weight
	 */
	public function getOrderWeight(): Weight
	{
		return $this->orderPayload->getOrderWeight();
	}

	/**
	 * returns order item
	 *
	 * @param Item $item
	 * @return array
	 */
	private function getLineItem(Item $item): array
	{
		// @see https://goshippo.com/docs/reference#orders-line-item
		$quantity = $item->getQuantity();

		$orderItem = [];
		$orderItem['sku'] = $this->emptyToNull->convert($item->getSku());
		$orderItem['title'] = $item->getName();
		$orderItem['quantity'] = $quantity;
		// Total price paid by the buyer for this item (or these items, if quantity > 1).
		// We have found that Shippo multiplies it by quantity, so we should not do it here.
		$orderItem['total_price'] = $item->getValue();

		$weight = $item->getWeight()->getWeight();
		if ($weight > 0) {
			// Total weight of this/these item(s). Instead of specifying the weight of all items,
			// you can also set the total_weight value of the order object.
			// We have found that Shippo multiplies it by quantity, so we should not do it here.
			$orderItem['weight'] = $weight;
			$orderItem['weight_unit'] = $item->getWeight()->getWeightUnit();
		}

		return $orderItem;
	}
}
