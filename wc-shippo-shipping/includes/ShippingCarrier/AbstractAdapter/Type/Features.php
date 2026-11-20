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

class Features implements FeaturesInterface
{
	/**
	 * returns true when sandbox feature is supported
	 *
	 * @return bool
	 */
	public function hasSandboxFeature(): bool
	{
		return true;
	}

	/**
	 * returns true when shipment date feature is supported
	 *
	 * @return bool
	 */
	public function hasShipmentDateFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when carriers feature is supported
	 *
	 * @return bool
	 */
	public function hasCarriersFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when get shipments feature is supported
	 *
	 * @return bool
	 */
	public function hasGetShipmentsFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when get shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasGetShipmentFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when link shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasLinkShipmentFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when get rates per carrier feature is supported
	 *
	 * @return bool
	 */
	public function hasRequestPerCarrierFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when get rates feature is supported
	 *
	 * @return bool
	 */
	public function hasGetRatesFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when create shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasCreateShipmentFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when buy shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasBuyShipmentFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when cancel shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasCancelShipmentFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when refund shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasRefundShipmentFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when create order before creating shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasCreateOrderForShipmentFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when create order feature is supported
	 *
	 * @return bool
	 */
	public function hasCreateOrderFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when get order feature is supported
	 *
	 * @return bool
	 */
	public function hasGetOrderFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when create batch feature is supported
	 *
	 * @return bool
	 */
	public function hasCreateBatchFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when get batch feature is supported
	 *
	 * @return bool
	 */
	public function hasGetBatchFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when create manifest feature is supported
	 *
	 * @return bool
	 */
	public function hasCreateManifestFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when custom items feature is supported
	 *
	 * @return bool
	 */
	public function hasCustomItemsFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when tariff feature is supported
	 *
	 * @return bool
	 */
	public function hasTariffFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when manufacturer feature is supported
	 *
	 * @return bool
	 */
	public function hasManufacturerFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when SKU feature is supported
	 *
	 * @return bool
	 */
	public function hasSkuFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when use seller address feature is supported
	 *
	 * @return bool
	 */
	public function hasUseSellerAddressFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when return label feature is supported
	 *
	 * @return bool
	 */
	public function hasReturnLabelFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when address validation feature is supported
	 *
	 * @return bool
	 */
	public function hasAddressValidationFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when media mail feature is supported
	 *
	 * @return bool
	 */
	public function hasMediaMailFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when origin feature is supported
	 *
	 * @return bool
	 */
	public function hasOriginFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when return address feature is supported
	 *
	 * @return bool
	 */
	public function hasReturnAddressFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when insurance feature is supported
	 *
	 * @return bool
	 */
	public function hasInsuranceFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when signature feature is supported
	 *
	 * @return bool
	 */
	public function hasSignatureFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when alcohol feature is supported
	 *
	 * @return bool
	 */
	public function hasAlcoholFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when dry ice feature is supported
	 *
	 * @return bool
	 */
	public function hasDryIceFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when COD feature is supported
	 *
	 * @return bool
	 */
	public function hasCodFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when display delivery feature is supported
	 *
	 * @return bool
	 */
	public function hasDisplayDeliveryTimeFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when display tracking type feature is supported
	 *
	 * @return bool
	 */
	public function hasDisplayTrackingTypeFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when freight class feature is supported
	 *
	 * @return bool
	 */
	public function hasFreightClassFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when pickup feature is supported
	 *
	 * @return bool
	 */
	public function hasPickupFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when locations feature is supported
	 *
	 * @return bool
	 */
	public function hasLocationsFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when saturday delivery feature is supported
	 *
	 * @return bool
	 */
	public function hasSaturdayDeliveryFeature(): bool
	{
		return false;
	}

	/**
	 * returns true when hold for pickup feature is supported
	 *
	 * @return bool
	 */
	public function hasHoldForPickupFeature(): bool
	{
		return false;
	}
}
