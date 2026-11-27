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

class Features extends \OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Features
{
	/**
	 * returns true when shipment date feature is supported
	 *
	 * @return bool
	 */
	public function hasShipmentDateFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when get rates feature is supported
	 *
	 * @return boolean
	 */
	public function hasGetRatesFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when get shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasGetShipmentFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when create order feature is supported
	 *
	 * @return boolean
	 */
	public function hasCreateOrderForShipmentFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when get shipments feature is supported
	 *
	 * @return boolean
	 */
	public function hasGetShipmentsFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when create manifest feature is supported
	 *
	 * @return boolean
	 */
	public function hasCreateManifestFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when create shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasCreateShipmentFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when buy shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasBuyShipmentFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when refund shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasRefundShipmentFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when create order feature is supported
	 *
	 * @return boolean
	 */
	public function hasCreateOrderFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when get order feature is supported
	 *
	 * @return boolean
	 */
	public function hasGetOrderFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when address validation feature is supported
	 *
	 * @return boolean
	 */
	public function hasAddressValidationFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when custom items feature is supported
	 *
	 * @return boolean
	 */
	public function hasCustomItemsFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when tariff feature is supported
	 *
	 * @return boolean
	 */
	public function hasTariffFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when use seller address feature is supported
	 *
	 * @return boolean
	 */
	public function hasUseSellerAddressFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when return label feature is supported
	 *
	 * @return boolean
	 */
	public function hasReturnLabelFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when origin feature is supported
	 *
	 * @return boolean
	 */
	public function hasOriginFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when insurance feature is supported
	 *
	 * @return boolean
	 */
	public function hasInsuranceFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when signature feature is supported
	 *
	 * @return boolean
	 */
	public function hasSignatureFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when alcohol feature is supported
	 *
	 * @return boolean
	 */
	public function hasAlcoholFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when dry ice feature is supported
	 *
	 * @return boolean
	 */
	public function hasDryIceFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when alcohol feature is supported
	 *
	 * @return boolean
	 */
	public function hasCodFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when display delivery feature is supported
	 *
	 * @return boolean
	 */
	public function hasDisplayDeliveryTimeFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when saturday delivery feature is supported
	 *
	 * @return boolean
	 */
	public function hasSaturdayDeliveryFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when return address feature is supported
	 *
	 * @return bool
	 */
	public function hasReturnAddressFeature(): bool
	{
		return true;
	}
}
