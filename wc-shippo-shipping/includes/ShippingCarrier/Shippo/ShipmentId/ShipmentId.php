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

namespace OneTeamSoftware\ShippingCarrier\Shippo\ShipmentId;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\ShipmentId\ShipmentId as BaseShipmentId;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\ShipmentId\StringBuilder;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\ShipmentId\StringParser;

class ShipmentId extends BaseShipmentId
{
	/**
	 * constructor
	 *
	 * @param string $shipmentId
	 */
	public function __construct(string $shipmentId)
	{
		$parts = new Parts();

		parent::__construct(new StringParser($parts), new StringBuilder($parts), $shipmentId);
	}

	/**
	 * returns service
	 *
	 * @return string
	 */
	public function getService(): string
	{
		return $this->get('service');
	}

	/**
	 * returns shipment id
	 *
	 * @return string
	 */
	public function getShipmentId(): string
	{
		return $this->get('shipment_id');
	}

	/**
	 * returns carrier
	 *
	 * @return string
	 */
	public function getCarrier(): string
	{
		return $this->get('carrier');
	}

	/**
	 * returns carrier id
	 *
	 * @return string
	 */
	public function getCarrierId(): string
	{
		return $this->get('carrier_id');
	}

	/**
	 * returns tracking code
	 *
	 * @return string
	 */
	public function getCarrierTrackingCode(): string
	{
		return $this->get('carrier_tracking_code');
	}

	/**
	 * returns from addresss id
	 *
	 * @return string
	 */
	public function getFromAddressId(): string
	{
		return $this->get('from_address_id');
	}

	/**
	 * returns rate id
	 *
	 * @return string
	 */
	public function getRateId(): string
	{
		return $this->get('rate_id');
	}

	/**
	 * returns transaction id
	 *
	 * @return string
	 */
	public function getTransactionId(): string
	{
		return $this->get('transaction_id');
	}
}
