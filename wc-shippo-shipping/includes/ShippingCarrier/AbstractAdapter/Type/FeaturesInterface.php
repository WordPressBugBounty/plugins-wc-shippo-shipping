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

interface FeaturesInterface
{
	/**
	 * returns true when sandbox feature is supported
	 *
	 * @return bool
	 */
	public function hasSandboxFeature(): bool;

	/**
	 * returns true when shipment date feature is supported
	 *
	 * @return bool
	 */
	public function hasShipmentDateFeature(): bool;

	/**
	 * returns true when carriers feature is supported
	 *
	 * @return bool
	 */
	public function hasCarriersFeature(): bool;

	/**
	 * returns true when get shipments feature is supported
	 *
	 * @return bool
	 */
	public function hasGetShipmentsFeature(): bool;

	/**
	 * returns true when get shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasGetShipmentFeature(): bool;

	/**
	 * returns true when link shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasLinkShipmentFeature(): bool;

	/**
	 * returns true when get rates per carrier feature is supported
	 *
	 * @return bool
	 */
	public function hasRequestPerCarrierFeature(): bool;

	/**
	 * returns true when get rates feature is supported
	 *
	 * @return bool
	 */
	public function hasGetRatesFeature(): bool;

	/**
	 * returns true when create shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasCreateShipmentFeature(): bool;

	/**
	 * returns true when buy shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasBuyShipmentFeature(): bool;

	/**
	 * returns true when cancel shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasCancelShipmentFeature(): bool;

	/**
	 * returns true when refund shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasRefundShipmentFeature(): bool;

	/**
	 * returns true when create order before creating shipment feature is supported
	 *
	 * @return bool
	 */
	public function hasCreateOrderForShipmentFeature(): bool;

	/**
	 * returns true when create order feature is supported
	 *
	 * @return bool
	 */
	public function hasCreateOrderFeature(): bool;

	/**
	 * returns true when get order feature is supported
	 *
	 * @return bool
	 */
	public function hasGetOrderFeature(): bool;

	/**
	 * returns true when create batch feature is supported
	 *
	 * @return bool
	 */
	public function hasCreateBatchFeature(): bool;

	/**
	 * returns true when get batch feature is supported
	 *
	 * @return bool
	 */
	public function hasGetBatchFeature(): bool;

	/**
	 * returns true when create manifest feature is supported
	 *
	 * @return bool
	 */
	public function hasCreateManifestFeature(): bool;

	/**
	 * returns true when custom items feature is supported
	 *
	 * @return bool
	 */
	public function hasCustomItemsFeature(): bool;

	/**
	 * returns true when tariff feature is supported
	 *
	 * @return bool
	 */
	public function hasTariffFeature(): bool;

	/**
	 * returns true when manufacturer feature is supported
	 *
	 * @return bool
	 */
	public function hasManufacturerFeature(): bool;

	/**
	 * returns true when SKU feature is supported
	 *
	 * @return bool
	 */
	public function hasSkuFeature(): bool;

	/**
	 * returns true when use seller address feature is supported
	 *
	 * @return bool
	 */
	public function hasUseSellerAddressFeature(): bool;

	/**
	 * returns true when return label feature is supported
	 *
	 * @return bool
	 */
	public function hasReturnLabelFeature(): bool;

	/**
	 * returns true when address validation feature is supported
	 *
	 * @return bool
	 */
	public function hasAddressValidationFeature(): bool;

	/**
	 * returns true when media mail feature is supported
	 *
	 * @return bool
	 */
	public function hasMediaMailFeature(): bool;

	/**
	 * returns true when origin feature is supported
	 *
	 * @return bool
	 */
	public function hasOriginFeature(): bool;

	/**
	 * returns true when return address feature is supported
	 *
	 * @return bool
	 */
	public function hasReturnAddressFeature(): bool;

	/**
	 * returns true when insurance feature is supported
	 *
	 * @return bool
	 */
	public function hasInsuranceFeature(): bool;

	/**
	 * returns true when signature feature is supported
	 *
	 * @return bool
	 */
	public function hasSignatureFeature(): bool;

	/**
	 * returns true when alcohol feature is supported
	 *
	 * @return bool
	 */
	public function hasAlcoholFeature(): bool;

	/**
	 * returns true when dry ice feature is supported
	 *
	 * @return bool
	 */
	public function hasDryIceFeature(): bool;

	/**
	 * returns true when COD feature is supported
	 *
	 * @return bool
	 */
	public function hasCodFeature(): bool;

	/**
	 * returns true when display delivery feature is supported
	 *
	 * @return bool
	 */
	public function hasDisplayDeliveryTimeFeature(): bool;

	/**
	 * returns true when display tracking type feature is supported
	 *
	 * @return bool
	 */
	public function hasDisplayTrackingTypeFeature(): bool;

	/**
	 * returns true when freight class feature is supported
	 *
	 * @return bool
	 */
	public function hasFreightClassFeature(): bool;

	/**
	 * returns true when pickup feature is supported
	 *
	 * @return bool
	 */
	public function hasPickupFeature(): bool;

	/**
	 * returns true when locations feature is supported
	 *
	 * @return bool
	 */
	public function hasLocationsFeature(): bool;

	/**
	 * returns true when saturday delivery feature is supported
	 *
	 * @return bool
	 */
	public function hasSaturdayDeliveryFeature(): bool;

	/**
	 * returns true when hold for pickup feature is supported
	 *
	 * @return bool
	 */
	public function hasHoldForPickupFeature(): bool;
}
