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

namespace OneTeamSoftware\WC\Shipping\Hooks;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\AdapterInterface;

class Adapter
{
	private string $id;

	private AdapterInterface $adapter;

	/**
	 * @var mixed[]
	 */
	private ?array $contentTypes;

	/**
	 * @var mixed[]
	 */
	private ?array $signatureTypes;

	/**
	 * @var mixed[]
	 */
	private ?array $codMethods;

	/**
	 * constructor
	 *
	 * @param string $id
	 * @param AdapterInterface $adapter
	 */
	public function __construct(string $id, AdapterInterface $adapter)
	{
		$this->id = $id;
		$this->adapter = $adapter;
		$this->contentTypes = null;
		$this->signatureTypes = null;
		$this->codMethods = null;
	}

	/**
	 * registers in WP by hooking to all kinds of events
	 *
	 * @return void
	 */
	public function register(): void
	{
		add_filter(HookNames::forMethod($this->id, HookNames::GET_CARRIERS), [$this, 'getCarriers'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_SERVICES), [$this, 'getServices'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_STORES), [$this, 'getStores'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_WAREHOUSES), [$this, 'getWarehouses'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_INTEGRATION_FORM_FIELDS), [$this, 'getIntegrationFormFields'], 1, 1);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_DEFAULT_CURRENCY), [$this, 'getDefaultCurrency'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_STATUSES), [$this, 'getStatuses'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_CONTENT_TYPES), [$this, 'getContentTypes'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_LABEL_FORMATS), [$this, 'getLabelFormats'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_SANDBOX_FEATURE), [$this, 'hasSandboxFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_CUSTOM_ITEMS_FEATURE), [$this, 'hasCustomItemsFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_TARIFF_FEATURE), [$this, 'hasTariffFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_MANUFACTURER_FEATURE), [$this, 'hasManufacturerFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_USE_SELLER_ADDRESS_FEATURE), [$this, 'hasUseSellerAddressFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_CREATE_SHIPMENT_FEATURE), [$this, 'hasCreateShipmentFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_CANCEL_SHIPMENT_FEATURE), [$this, 'hasCancelShipmentFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_ADDRESS_VALIDATION_FEATURE), [$this, 'hasAddressValidationFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_GET_SHIPMENT_FEATURE), [$this, 'hasGetShipmentFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_LINK_SHIPMENT_FEATURE), [$this, 'hasLinkShipmentFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_REQUEST_PER_CARRIER_FEATURE), [$this, 'hasRequestPerCarrierFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_MEDIA_MAIL_FEATURE), [$this, 'hasMediaMailFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_ORIGIN_FEATURE), [$this, 'hasOriginFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_RETURN_ADDRESS_FEATURE), [$this, 'hasReturnAddressFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_INSURANCE_FEATURE), [$this, 'hasInsuranceFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_SIGNATURE_FEATURE), [$this, 'hasSignatureFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_ALCOHOL_FEATURE), [$this, 'hasAlcoholFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_DRY_ICE_FEATURE), [$this, 'hasDryIceFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_COD_FEATURE), [$this, 'hasCodFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_DISPLAY_DELIVERY_TIME_FEATURE), [$this, 'hasDisplayDeliveryTimeFeature'], 1, 0);
		add_filter(
			HookNames::forMethod($this->id, HookNames::HAS_CREATE_ORDER_FOR_SHIPMENT_FEATURE),
			[$this, 'hasCreateOrderForShipmentFeature'],
			1,
			0
		);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_CREATE_ORDER_FEATURE), [$this, 'hasCreateOrderFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_CREATE_MANIFEST_FEATURE), [$this, 'hasCreateManifestFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_GET_SHIPMENTS_FEATURE), [$this, 'hasGetShipmentsFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_SATURDAY_DELIVERY_FEATURE), [$this, 'hasSaturdayDeliveryFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_HOLD_FOR_PICKUP_FEATURE), [$this, 'hasHoldForPickupFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_GET_RATES_FEATURE), [$this, 'hasGetRatesFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_SHIPMENT_DATE_FEATURE), [$this, 'hasShipmentDateFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::HAS_GET_ORDER_FEATURE), [$this, 'hasGetOrderFeature'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_SIGNATURE_TYPES), [$this, 'getSignatureTypes'], 1, 0);
		add_filter(HookNames::forMethod($this->id, HookNames::GET_COD_METHODS), [$this, 'getCodMethods'], 1, 0);
	}

	/**
	 * returns adapter name
	 *
	 * @return string
	 */
	public function getName(): string
	{
		return $this->adapter->getName();
	}

	/**
	 * returns supported carriers
	 *
	 * @return array
	 */
	public function getCarriers(): array
	{
		return $this->adapter->getTypes()->getCarriers()->toArray();
	}

	/**
	 * returns default currency
	 *
	 * @return string
	 */
	public function getDefaultCurrency(): string
	{
		$currencies = $this->adapter->getTypes()->getCurrencies();
		$currency = $currencies->getDefaultKey();

		if (function_exists('get_woocommerce_currency') && $currencies->has(get_woocommerce_currency())) {
			$currency = get_woocommerce_currency();
		}

		return $currency;
	}

	/**
	 * returns available services
	 *
	 * @return array
	 */
	public function getServices(): array
	{
		return $this->adapter->getTypes()->getServices()->toArray();
	}

	/**
	 * returns a list of available stores
	 *
	 * @return array
	 */
	public function getStores(): array
	{
		return $this->adapter->getTypes()->getStores()->toArray();
	}

	/**
	 * returns a list of available warehouses
	 *
	 * @return array
	 */
	public function getWarehouses(): array
	{
		return $this->adapter->getTypes()->getWarehouses()->toArray();
	}

	/**
	 * returns package types
	 *
	 * @return array
	 */
	public function getPackageTypes(): array
	{
		return $this->adapter->getTypes()->getPackageTypes()->toArray();
	}

	/**
	 * returns label formats
	 *
	 * @return array
	 */
	public function getLabelFormats(): array
	{
		return $this->adapter->getTypes()->getLabelFormats()->toArray();
	}

	/**
	 * returns integration form fields
	 *
	 * @param array $formFields
	 * @return array
	 */
	public function getIntegrationFormFields(array $formFields): array
	{
		$formFields += $this->adapter->getForm()->getFields();

		return $formFields;
	}

	/**
	 * returns a list of currencies
	 *
	 * @return array
	 */
	public function getCurrencies(): array
	{
		return $this->adapter->getTypes()->getCurrencies()->toArray();
	}

	/**
	 * returns a list of available statuses
	 *
	 * @return array
	 */
	public function getStatuses(): array
	{
		return $this->adapter->getTypes()->getStatuses()->toArray();
	}

	/**
	 * returns a list of completed statuses
	 *
	 * @return array
	 */
	public function getCompletedStatuses(): array
	{
		return $this->adapter->getTypes()->getCompletedStatuses()->toArray();
	}

	/**
	 * returns a list of content types
	 *
	 * @return array
	 */
	public function getContentTypes(): array
	{
		if (is_array($this->contentTypes)) {
			return $this->contentTypes;
		}

		$this->contentTypes = [
			'MERCHANDISE' => __('Merchandise', $this->id),
			'DOCUMENTS' => __('Documents', $this->id),
			'GIFT' => __('Gift', $this->id),
			'RETURNED_GOODS' => __('Returned Goods', $this->id),
			'SAMPLE' => __('Sample', $this->id),
			'OTHER' => __('Other', $this->id),
		];

		$this->contentTypes = $this->filterByAllowedKeys(
			$this->contentTypes,
			array_keys($this->adapter->getTypes()->getContentTypes()->toArray())
		);

		return $this->contentTypes;
	}

	/**
	 * returns true when shipment can be bought
	 *
	 * @param mixed $value
	 * @param array $shipment
	 * @return boolean
	 */
	public function canBuy($value, array $shipment): bool
	{
		return $this->adapter->canBuyShipment($shipment);
	}

	/**
	 * returns true when shipment can be cancelled
	 *
	 * @param mixed $value
	 * @param array $shipment
	 * @return boolean
	 */
	public function canCancel($value, array $shipment): bool
	{
		return $this->adapter->canCancelShipment($shipment);
	}

	/**
	 * returns true when shipment can be refunded
	 *
	 * @param mixed $value
	 * @param array $shipment
	 * @return boolean
	 */
	public function canRefund($value, array $shipment): bool
	{
		return $this->adapter->canRefundShipment($shipment);
	}

	/**
	 * returns true when sandbox feature is supported
	 *
	 * @return boolean
	 */
	public function hasSandboxFeature(): bool
	{
		return $this->adapter->getFeatures()->hasSandboxFeature();
	}

	/**
	 * returns true when custom items feature is supported
	 *
	 * @return boolean
	 */
	public function hasCustomItemsFeature(): bool
	{
		return $this->adapter->getFeatures()->hasCustomItemsFeature();
	}

	/**
	 * returns true when tariff feature is supported
	 *
	 * @return boolean
	 */
	public function hasTariffFeature(): bool
	{
		return $this->adapter->getFeatures()->hasTariffFeature();
	}

	/**
	 * returns true when manufacturer feature is supported
	 *
	 * @return boolean
	 */
	public function hasManufacturerFeature(): bool
	{
		return $this->adapter->getFeatures()->hasManufacturerFeature();
	}

	/**
	 * returns true when SKU feature is supported
	 *
	 * @return boolean
	 */
	public function hasSkuFeature(): bool
	{
		return $this->adapter->getFeatures()->hasSkuFeature();
	}

	/**
	 * returns true when use seller address feature is supported
	 *
	 * @return boolean
	 */
	public function hasUseSellerAddressFeature(): bool
	{
		return $this->adapter->getFeatures()->hasUseSellerAddressFeature();
	}

	/**
	 * returns true when create shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasCreateShipmentFeature(): bool
	{
		return $this->adapter->getFeatures()->hasCreateShipmentFeature();
	}

	/**
	 * returns true when buy shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasBuyShipmentFeature(): bool
	{
		return $this->adapter->getFeatures()->hasBuyShipmentFeature();
	}

	/**
	 * returns true when refund shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasRefundShipmentFeature(): bool
	{
		return $this->adapter->getFeatures()->hasRefundShipmentFeature();
	}

	/**
	 * returns true when cancel shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasCancelShipmentFeature(): bool
	{
		return $this->adapter->getFeatures()->hasCancelShipmentFeature();
	}

	/**
	 * returns true when return label feature is supported
	 *
	 * @return boolean
	 */
	public function hasReturnLabelFeature(): bool
	{
		return $this->adapter->getFeatures()->hasReturnLabelFeature();
	}

	/**
	 * returns true when address validation feature is supported
	 *
	 * @return boolean
	 */
	public function hasAddressValidationFeature(): bool
	{
		return $this->adapter->getFeatures()->hasAddressValidationFeature();
	}

	/**
	 * returns true when get shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasGetShipmentFeature(): bool
	{
		return $this->adapter->getFeatures()->hasGetShipmentFeature();
	}

	/**
	 * returns true when link shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasLinkShipmentFeature(): bool
	{
		return $this->adapter->getFeatures()->hasLinkShipmentFeature();
	}

	/**
	 * returns true when request per carrier feature is supported
	 *
	 * @return boolean
	 */
	public function hasRequestPerCarrierFeature(): bool
	{
		return $this->adapter->getFeatures()->hasRequestPerCarrierFeature();
	}

	/**
	 * returns true when media mail feature is supported
	 *
	 * @return boolean
	 */
	public function hasMediaMailFeature(): bool
	{
		return $this->adapter->getFeatures()->hasMediaMailFeature();
	}

	/**
	 * returns true when origin feature is supported
	 *
	 * @return boolean
	 */
	public function hasOriginFeature(): bool
	{
		return $this->adapter->getFeatures()->hasOriginFeature();
	}

	/**
	 * returns true when return address feature is supported
	 *
	 * @return boolean
	 */
	public function hasReturnAddressFeature(): bool
	{
		return $this->adapter->getFeatures()->hasReturnAddressFeature();
	}

	/**
	 * returns true when insurance feature is supported
	 *
	 * @return boolean
	 */
	public function hasInsuranceFeature(): bool
	{
		return $this->adapter->getFeatures()->hasInsuranceFeature();
	}

	/**
	 * returns true when signature feature is supported
	 *
	 * @return boolean
	 */
	public function hasSignatureFeature(): bool
	{
		return $this->adapter->getFeatures()->hasSignatureFeature();
	}

	/**
	 * returns true when alcohol feature is supported
	 *
	 * @return boolean
	 */
	public function hasAlcoholFeature(): bool
	{
		return $this->adapter->getFeatures()->hasAlcoholFeature();
	}

	/**
	 * returns true when dry ice feature is supported
	 *
	 * @return boolean
	 */
	public function hasDryIceFeature(): bool
	{
		return $this->adapter->getFeatures()->hasDryIceFeature();
	}

	/**
	 * returns true when COD feature is supported
	 *
	 * @return boolean
	 */
	public function hasCodFeature(): bool
	{
		return $this->adapter->getFeatures()->hasCodFeature();
	}

	/**
	 * returns true when display tracking type feature is supported
	 *
	 * @return boolean
	 */
	public function hasDisplayTrackingTypeFeature(): bool
	{
		return $this->adapter->getFeatures()->hasDisplayTrackingTypeFeature();
	}

	/**
	 * returns true when display delivery time feature is supported
	 *
	 * @return boolean
	 */
	public function hasDisplayDeliveryTimeFeature(): bool
	{
		return $this->adapter->getFeatures()->hasDisplayDeliveryTimeFeature();
	}

	/**
	 * returns true when freight class feature is supported
	 *
	 * @return boolean
	 */
	public function hasFreightClassFeature(): bool
	{
		return $this->adapter->getFeatures()->hasFreightClassFeature();
	}

	/**
	 * returns true when create order for shipment feature is supported
	 *
	 * @return boolean
	 */
	public function hasCreateOrderForShipmentFeature(): bool
	{
		return $this->adapter->getFeatures()->hasCreateOrderForShipmentFeature();
	}

	/**
	 * returns true when create order feature is supported
	 *
	 * @return boolean
	 */
	public function hasCreateOrderFeature(): bool
	{
		return $this->adapter->getFeatures()->hasCreateOrderFeature();
	}

	/**
	 * returns true when create manifest feature is supported
	 *
	 * @return boolean
	 */
	public function hasCreateManifestFeature(): bool
	{
		return $this->adapter->getFeatures()->hasCreateManifestFeature();
	}

	/**
	 * returns true when carriers feature is supported
	 *
	 * @return boolean
	 */
	public function hasCarriersFeature(): bool
	{
		return $this->adapter->getFeatures()->hasCarriersFeature();
	}

	/**
	 * returns true when get shipments feature is supported
	 *
	 * @return boolean
	 */
	public function hasGetShipmentsFeature(): bool
	{
		return $this->adapter->getFeatures()->hasGetShipmentsFeature();
	}

	/**
	 * returns true when Saturday delivery feature is supported
	 *
	 * @return boolean
	 */
	public function hasSaturdayDeliveryFeature(): bool
	{
		return $this->adapter->getFeatures()->hasSaturdayDeliveryFeature();
	}

	/**
	 * returns true when hold for pickup feature is supported
	 *
	 * @return boolean
	 */
	public function hasHoldForPickupFeature(): bool
	{
		return $this->adapter->getFeatures()->hasHoldForPickupFeature();
	}

	/**
	 * returns true when get rates feature is supported
	 *
	 * @return boolean
	 */
	public function hasGetRatesFeature(): bool
	{
		return $this->adapter->getFeatures()->hasGetRatesFeature();
	}

	/**
	 * returns true when a user-selected ship date feature is supported
	 *
	 * @return boolean
	 */
	public function hasShipmentDateFeature(): bool
	{
		return $this->adapter->getFeatures()->hasShipmentDateFeature();
	}

	/**
	 * returns true when get order feature is supported
	 *
	 * @return boolean
	 */
	public function hasGetOrderFeature(): bool
	{
		return $this->adapter->getFeatures()->hasGetOrderFeature();
	}

	/**
	 * returns true when shipment is domestic
	 *
	 * @param bool $isDomesticShipment
	 * @param array $shipment
	 * @return boolean
	 */
	public function isDomesticShipment(bool $isDomesticShipment, array $shipment): bool
	{
		return $this->adapter->isDomesticShipment($shipment);
	}

	/**
	 * returns a list of supported signature types
	 *
	 * @return array
	 */
	public function getSignatureTypes(): array
	{
		if (is_array($this->signatureTypes)) {
			return $this->signatureTypes;
		}

		$this->signatureTypes = [
			'NO_SIGNATURE' => __('No Signature', $this->id),
			'STANDARD' => __('Standard', $this->id),
			'ADULT' => __('Adult', $this->id),
			'CERTIFIED' => __('Certified', $this->id),
			'DIRECT' => __('Direct', $this->id),
			'INDIRECT' => __('Indirect', $this->id),
			'CARRIER_CONFIRMATION' => __('Carrier Confirmation', $this->id),
			'DO_NOT_SAFE_DROP' => __('Do not safe drop', $this->id),
		];

		$this->signatureTypes = $this->filterByAllowedKeys(
			$this->signatureTypes,
			array_keys($this->adapter->getTypes()->getSignatureTypes()->toArray())
		);

		return $this->signatureTypes;
	}

	/**
	 * returns a list of supported COD payment methods
	 *
	 * @return array
	 */
	public function getCodMethods(): array
	{
		if (is_array($this->codMethods)) {
			return $this->codMethods;
		}

		$this->codMethods = [
			'ANY' => __('Any', $this->id),
			'CASH' => __('Cash', $this->id),
			'CHECK' => __('Check', $this->id),
			'MONEY_ORDER' => __('Money Order', $this->id),
		];

		$this->codMethods = $this->filterByAllowedKeys(
			$this->codMethods,
			array_keys($this->adapter->getTypes()->getCodMethods()->toArray())
		);

		return $this->codMethods;
	}

	/**
	 * returns values with only allows keys
	 *
	 * @param array $values
	 * @param array $allowedKeys
	 * @return array
	 */
	private function filterByAllowedKeys(array $values, array $allowedKeys): array
	{
		$newValues = [];
		foreach ($allowedKeys as $key) {
			if (isset($values[$key])) {
				$newValues[$key] = $values[$key];
			}
		}

		return $newValues;
	}
}
