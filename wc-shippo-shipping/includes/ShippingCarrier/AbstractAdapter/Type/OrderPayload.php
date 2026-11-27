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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Address;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Dimensions;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Weight;

class OrderPayload
{
	/**
	 * @var Payload
	 */
	protected Payload $payload;

	/**
	 * constructor
	 *
	 * @param Payload $payload
	 */
	public function __construct(Payload $payload)
	{
		$this->payload = $payload;
	}

	/**
	 * make sure that it won't crash if unknown method will be called
	 *
	 * @param string $methodName
	 * @param array $arguments
	 * @return mixed
	 */
	public function __call(string $methodName, array $arguments)
	{
		return null;
	}

	/**
	 * returns underlying payload
	 *
	 * @return Payload
	 */
	public function getPayload(): Payload
	{
		return $this->payload;
	}

	/**
	 * returns order ID
	 *
	 * @return integer
	 */
	public function getOrderId(): int
	{
		return $this->payload->getOrderId();
	}

	/**
	 * returns order number
	 *
	 * @return string
	 */
	public function getOrderNumber(): string
	{
		return $this->payload->getOrderNumber();
	}

	/**
	 * returns package type
	 *
	 * @return string
	 */
	public function getPackageType(): string
	{
		$packageTypes = $this->payload->getTypes()->getPackageTypes();
		$packageType = $packageTypes->getKey($this->payload->getString('package_type'));

		return empty($packageType) ? $packageTypes->getDefaultKey() : $packageType;
	}

	/**
	 * returns billing address
	 *
	 * @return Address
	 */
	public function getBilling(): Address
	{
		return $this->payload->getAddress('billing');
	}

	/**
	 * returns destination address
	 *
	 * @return Address
	 */
	public function getDestination(): Address
	{
		return $this->payload->getDestination();
	}

	/**
	 * returns origin address
	 *
	 * @return Address
	 */
	public function getOrigin(): Address
	{
		return $this->payload->getOrigin();
	}

	/**
	 * returns order shipping service
	 *
	 * @return string
	 */
	public function getService(): string
	{
		return $this->payload->getService();
	}

	/**
	 * returns order shipping service name
	 *
	 * @return string
	 */
	public function getServiceName(): string
	{
		return $this->payload->getServiceName();
	}

	/**
	 * returns store
	 *
	 * @return string
	 */
	public function getStore(): string
	{
		return $this->payload->getStore();
	}

	/**
	 * returns currency
	 *
	 * @return string
	 */
	public function getCurrency(): string
	{
		return $this->payload->getCurrency();
	}

	/**
	 * returns warehouse
	 *
	 * @return string
	 */
	public function getWarehouse(): string
	{
		return $this->payload->getWarehouse();
	}

	/**
	 * returns when order has been created
	 *
	 * @return string
	 */
	public function getOrderCreatedAt(): string
	{
		return $this->payload->getTimeStamp('order_created_at', 'now');
	}

	/**
	 * returns order items
	 *
	 * @return array<\OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\Item>
	 */
	public function getOrderItems(): array
	{
		return $this->payload->getItems('order_items');
	}

	/**
	 * returns order status
	 *
	 * @return string
	 */
	public function getOrderStatus(): string
	{
		$orderStatuses = $this->payload->getTypes()->getOrderStatuses();
		$orderStatus = $orderStatuses->getValue($this->payload->getString('order_status'));

		return empty($orderStatus) ? $orderStatuses->getDefaultValue() : $orderStatus;
	}

	/**
	 * returns order total
	 *
	 * @return float
	 */
	public function getOrderTotal(): float
	{
		return $this->payload->getNumber('order_total');
	}

	/**
	 * returns order total tax
	 *
	 * @return float
	 */
	public function getOrderTotalTax(): float
	{
		return $this->payload->getNumber('order_total_tax');
	}

	/**
	 * returns shipping total
	 *
	 * @return float
	 */
	public function getOrderShippingTotal(): float
	{
		return $this->payload->getNumber('order_shipping_total');
	}

	/**
	 * returns order payment mehtod
	 *
	 * @return string
	 */
	public function getOrderPaymentMethod(): string
	{
		return $this->payload->getString('order_payment_method');
	}

	/**
	 * returns order customer notes
	 *
	 * @return string
	 */
	public function getOrderCustomerNotes(): string
	{
		return $this->payload->getString('order_customer_notes');
	}

	/**
	 * returns order internal notes
	 *
	 * @return array
	 */
	public function getOrderInternalNotes(): array
	{
		return $this->payload->getArray('order_internal_notes');
	}

	/**
	 * returns custom fields
	 *
	 * @return array
	 */
	public function getOrderCustomFields(): array
	{
		return $this->payload->getArray('order_custom_fields');
	}

	/**
	 * returns order coupon codes
	 *
	 * @return array
	 */
	public function getOrderCouponCodes(): array
	{
		return $this->payload->getArray('order_coupon_codes');
	}

	/**
	 * returns order dimensions
	 *
	 * @return Dimensions
	 */
	public function getOrderDimensions(): Dimensions
	{
		return $this->payload->getDimensions('order_dimensions');
	}

	/**
	 * returns order weight
	 *
	 * @return Weight
	 */
	public function getOrderWeight(): Weight
	{
		return $this->payload->getWeight('order_weight');
	}
}
