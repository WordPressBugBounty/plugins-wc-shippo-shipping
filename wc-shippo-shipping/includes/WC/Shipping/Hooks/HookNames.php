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

/**
 * Defines WordPress hook-name suffixes for the WC Shipping free package.
 *
 * Every hook is fired as `{$id}_{SUFFIX}` where `$id` is the shipping-method ID
 * (e.g. `wc_shippo_shipping`). Use {@see forMethod()} to build the full hook name.
 *
 * Usage example:
 * ```php
 * // Filter available services
 * add_filter(
 *     HookNames::forMethod('wc_shippo_shipping', HookNames::GET_SERVICES),
 *     function (array $services): array {
 *         // Modify services
 *         return $services;
 *     }
 * );
 * ```
 *
 * @since 2.5.0
 */
class HookNames
{
	/**
	 * Filter the list of shipping services returned by the provider.
	 *
	 * Allows adding, removing, or reordering services before they are
	 * presented in the admin settings or used for rate calculation.
	 *
	 * @api
	 * @since 2.5.0
	 * @category UC1: Customize Available Services & Carriers
	 * @param array $services Associative array of `serviceCode => serviceLabel`.
	 * @return array Filtered services array.
	 * @example
	 * ```php
	 * add_filter('wc_shippo_shipping_getServices', function (array $services): array {
	 *     unset($services['usps_priority']);
	 *     return $services;
	 * });
	 * ```
	 */
	public const GET_SERVICES = 'getServices';

	/**
	 * Filter the list of carriers returned by the provider.
	 *
	 * Allows adding, removing, or reordering carriers before they are
	 * presented in the admin settings or used for rate calculation.
	 *
	 * @api
	 * @since 2.5.0
	 * @category UC1: Customize Available Services & Carriers
	 * @param array $carriers Associative array of `carrierCode => carrierLabel`.
	 * @return array Filtered carriers array.
	 * @example
	 * ```php
	 * add_filter('wc_shippo_shipping_getCarriers', function (array $carriers): array {
	 *     unset($carriers['dhl_express']);
	 *     return $carriers;
	 * });
	 * ```
	 */
	public const GET_CARRIERS = 'getCarriers';

	/**
	 * Filter the human-readable service name displayed to customers.
	 *
	 * @api
	 * @since 2.5.0
	 * @category UC1: Customize Available Services & Carriers
	 * @param string $serviceName The service display name.
	 * @return string Filtered service name.
	 * @example
	 * ```php
	 * add_filter('wc_shippo_shipping_service_name', function (string $name): string {
	 *     return str_replace('USPS', 'US Postal Service', $name);
	 * });
	 * ```
	 */
	public const SERVICE_NAME = 'service_name';

	// =========================================================================
	// PUBLIC API — UC6: Customize Data Lookups
	// =========================================================================

	/**
	 * Filter the list of supported currencies.
	 *
	 * @api
	 * @since 2.5.0
	 * @category UC6: Customize Data Lookups
	 * @param array $currencies Associative array of `currencyCode => currencyLabel`.
	 * @return array Filtered currencies array.
	 * @example
	 * ```php
	 * add_filter('wc_shippo_shipping_getCurrencies', function (array $currencies): array {
	 *     return array_intersect_key($currencies, array_flip(['USD', 'EUR', 'GBP']));
	 * });
	 * ```
	 */
	public const GET_CURRENCIES = 'getCurrencies';

	/**
	 * Filter the default currency code.
	 *
	 * @api
	 * @since 2.5.0
	 * @category UC6: Customize Data Lookups
	 * @param string $currency Default currency code (e.g. `USD`).
	 * @return string Filtered currency code.
	 * @example
	 * ```php
	 * add_filter('wc_shippo_shipping_getDefaultCurrency', function (string $currency): string {
	 *     return 'EUR';
	 * });
	 * ```
	 */
	public const GET_DEFAULT_CURRENCY = 'getDefaultCurrency';

	/**
	 * Filter the list of supported package types.
	 *
	 * @api
	 * @since 2.5.0
	 * @category UC6: Customize Data Lookups
	 * @param array $packageTypes Associative array of `typeCode => typeLabel`.
	 * @return array Filtered package types array.
	 * @example
	 * ```php
	 * add_filter('wc_shippo_shipping_getPackageTypes', function (array $types): array {
	 *     unset($types['pallet']);
	 *     return $types;
	 * });
	 * ```
	 */
	public const GET_PACKAGE_TYPES = 'getPackageTypes';

	/**
	 * Filter the list of supported label formats.
	 *
	 * @api
	 * @since 2.5.0
	 * @category UC6: Customize Data Lookups
	 * @param array $labelFormats Associative array of `formatCode => formatLabel`.
	 * @return array Filtered label formats array.
	 * @example
	 * ```php
	 * add_filter('wc_shippo_shipping_getLabelFormats', function (array $formats): array {
	 *     return ['PDF' => 'PDF', 'PNG' => 'PNG'];
	 * });
	 * ```
	 */
	public const GET_LABEL_FORMATS = 'getLabelFormats';

	/**
	 * Filter the list of supported content types for customs declarations.
	 *
	 * @api
	 * @since 2.5.0
	 * @category UC6: Customize Data Lookups
	 * @param array $contentTypes Associative array of `typeCode => typeLabel`.
	 * @return array Filtered content types array.
	 * @example
	 * ```php
	 * add_filter('wc_shippo_shipping_getContentTypes', function (array $types): array {
	 *     unset($types['gift']);
	 *     return $types;
	 * });
	 * ```
	 */
	public const GET_CONTENT_TYPES = 'getContentTypes';

	// =========================================================================
	// PUBLIC API — Feature List (FREE/PRO gating)
	// =========================================================================

	/**
	 * Filter the list of feature keys advertised by the `features` CLI command.
	 *
	 * The framework's FeaturesCommand builds a BASE list that EXCLUDES the
	 * keys in {@see PRO_ONLY_FEATURES}. A PRO overlay subscribes to this filter
	 * to ADD the pro-only label features back into the advertised list. A FREE
	 * build has no subscriber, so its command output stays rating-only and the
	 * FREE CLI never advertises label capabilities the build cannot deliver.
	 *
	 * @api
	 * @since 2.5.0
	 * @category UC1: Customize Available Services & Carriers
	 * @param string[] $featureNames PascalCase feature keys (e.g. `BuyShipment`).
	 * Each entry maps to a `{$id}_has{FeatureName}Feature` filter hook.
	 * @return string[] Filtered feature-key list.
	 * @example
	 * ```php
	 * add_filter('wc_shippo_shipping_featureList', function (array $featureNames): array {
	 *     return array_merge($featureNames, ['BuyShipment', 'RefundShipment']);
	 * });
	 * ```
	 */
	public const FEATURE_LIST = 'featureList';

	/**
	 * PascalCase feature keys advertised ONLY by PRO overlays.
	 *
	 * Single source of truth for the FREE/PRO feature split: the framework's
	 * FeaturesCommand subtracts these from its BASE iteration list, and each
	 * PRO overlay's featureList subscriber merges them back in. The keys match
	 * the {@see FEATURE_NAMES} casing in FeaturesCommand and the `has{FeatureName}Feature`
	 * filter hook naming, so the existing per-feature capability lookup is reused.
	 *
	 * Note: the matching Type/Features.php capability flags (hasBuyShipmentFeature
	 * etc.) remain `true` in BOTH editions because they describe carrier
	 * capability, not advertised build capability. This list only governs what
	 * the CLI advertises.
	 *
	 * @api
	 * @since 2.5.0
	 * @category UC1: Customize Available Services & Carriers
	 * @var string[]
	 */
	public const PRO_ONLY_FEATURES = [
		'BuyShipment',
		'RefundShipment',
		'CreateManifest',
		'GetShipment',
		'ReturnLabel',
		'AddressValidation',
	];

	// =========================================================================
	// INTERNAL — Feature Flags
	// =========================================================================

	/** @internal */
	public const HAS_ADDRESS_VALIDATION_FEATURE = 'hasAddressValidationFeature';

	/** @internal */
	public const HAS_ALCOHOL_FEATURE = 'hasAlcoholFeature';

	/** @internal */
	public const HAS_CARRIERS_FEATURE = 'hasCarriersFeature';

	/** @internal */
	public const HAS_COD_FEATURE = 'hasCodFeature';

	/** @internal */
	public const HAS_CREATE_MANIFEST_FEATURE = 'hasCreateManifestFeature';

	/** @internal */
	public const HAS_CREATE_ORDER_FEATURE = 'hasCreateOrderFeature';

	/** @internal */
	public const HAS_CREATE_ORDER_FOR_SHIPMENT_FEATURE = 'hasCreateOrderForShipmentFeature';

	/** @internal */
	public const HAS_CREATE_SHIPMENT_FEATURE = 'hasCreateShipmentFeature';

	/** @internal */
	public const HAS_BUY_SHIPMENT_FEATURE = 'hasBuyShipmentFeature';

	/** @internal */
	public const HAS_REFUND_SHIPMENT_FEATURE = 'hasRefundShipmentFeature';

	/** @internal */
	public const HAS_CANCEL_SHIPMENT_FEATURE = 'hasCancelShipmentFeature';

	/** @internal */
	public const HAS_CUSTOM_ITEMS_FEATURE = 'hasCustomItemsFeature';

	/** @internal */
	public const HAS_DISPLAY_DELIVERY_TIME_FEATURE = 'hasDisplayDeliveryTimeFeature';

	/** @internal */
	public const HAS_DISPLAY_TRACKING_TYPE_FEATURE = 'hasDisplayTrackingTypeFeature';

	/** @internal */
	public const HAS_DRY_ICE_FEATURE = 'hasDryIceFeature';

	/** @internal */
	public const HAS_FREIGHT_CLASS_FEATURE = 'hasFreightClassFeature';

	/** @internal */
	public const HAS_GET_ORDER_FEATURE = 'hasGetOrderFeature';

	/** @internal */
	public const HAS_GET_RATES_FEATURE = 'hasGetRatesFeature';

	/** @internal */
	public const HAS_GET_SHIPMENT_FEATURE = 'hasGetShipmentFeature';

	/** @internal */
	public const HAS_GET_SHIPMENTS_FEATURE = 'hasGetShipmentsFeature';

	/** @internal */
	public const HAS_HOLD_FOR_PICKUP_FEATURE = 'hasHoldForPickupFeature';

	/** @internal */
	public const HAS_INSURANCE_FEATURE = 'hasInsuranceFeature';

	/** @internal */
	public const HAS_LINK_SHIPMENT_FEATURE = 'hasLinkShipmentFeature';

	/** @internal */
	public const HAS_MANUFACTURER_FEATURE = 'hasManufacturerFeature';

	/** @internal */
	public const HAS_MEDIA_MAIL_FEATURE = 'hasMediaMailFeature';

	/** @internal */
	public const HAS_ORIGIN_FEATURE = 'hasOriginFeature';

	/** @internal */
	public const HAS_REQUEST_PER_CARRIER_FEATURE = 'hasRequestPerCarrierFeature';

	/** @internal */
	public const HAS_RETURN_ADDRESS_FEATURE = 'hasReturnAddressFeature';

	/** @internal */
	public const HAS_RETURN_LABEL_FEATURE = 'hasReturnLabelFeature';

	/** @internal */
	public const HAS_SANDBOX_FEATURE = 'hasSandboxFeature';

	/** @internal */
	public const HAS_SATURDAY_DELIVERY_FEATURE = 'hasSaturdayDeliveryFeature';

	/** @internal */
	public const HAS_SHIPMENT_DATE_FEATURE = 'hasShipmentDateFeature';

	/** @internal */
	public const HAS_SIGNATURE_FEATURE = 'hasSignatureFeature';

	/** @internal */
	public const HAS_SKU_FEATURE = 'hasSkuFeature';

	/** @internal */
	public const HAS_TARIFF_FEATURE = 'hasTariffFeature';

	/** @internal */
	public const HAS_USE_SELLER_ADDRESS_FEATURE = 'hasUseSellerAddressFeature';

	// =========================================================================
	// INTERNAL — Data Getters
	// =========================================================================

	/** @internal */
	public const GET_BOXES_FORM_FIELDS = 'getBoxesFormFields';

	/** @internal */
	public const GET_CARRIERS_FORM_FIELDS = 'getCarriersFormFields';

	/** @internal */
	public const GET_COD_METHODS = 'getCodMethods';

	/** @internal */
	public const GET_COMPLETED_STATUSES = 'getCompletedStatuses';

	/** @internal */
	public const GET_DEFAULT_SETTINGS = 'getDefaultSettings';

	/** @internal */
	public const GET_INTEGRATION_FORM_FIELDS = 'getIntegrationFormFields';

	/** @internal */
	public const GET_LICENSE_FORM_FIELDS = 'getLicenseFormFields';

	/** @internal */
	public const GET_NAME = 'getName';

	/** @internal */
	public const GET_PLUGIN_SETTINGS = 'getPluginSettings';

	/** @internal */
	public const GET_SERVICES_FORM_FIELDS = 'getServicesFormFields';

	/** @internal */
	public const GET_SIGNATURE_TYPES = 'getSignatureTypes';

	/** @internal */
	public const GET_STATES = 'get_states';

	/** @internal */
	public const GET_STATUSES = 'getStatuses';

	/** @internal */
	public const GET_STORES = 'getStores';

	/** @internal */
	public const GET_WAREHOUSES = 'getWarehouses';

	/** @internal */
	public const IS_DOMESTIC_SHIPMENT = 'isDomesticShipment';

	/** @internal */
	public const CAN_BUY = 'canBuy';

	/** @internal */
	public const CAN_CANCEL = 'canCancel';

	/** @internal */
	public const CAN_REFUND = 'canRefund';

	// =========================================================================
	// INTERNAL — Settings & State
	// =========================================================================

	/** @internal */
	public const ACTIVATE_LICENSE = 'activate_license';

	/** @internal */
	public const ASSETS_VERSION = 'assets_version';

	/** @internal */
	public const FIELD_DATA = 'field_data';

	/** @internal */
	public const FIELD_KEY = 'field_key';

	/** @internal */
	public const INIT_FORM_FIELDS = 'init_form_fields';

	/** @internal */
	public const INIT_INSTANCE_FORM_FIELDS = 'init_instance_form_fields';

	/** @internal */
	public const INSTANCE_SETTINGS_VALUES = 'instance_settings_values';

	/** @internal */
	public const IS_AVAILABLE = 'is_available';

	/** @internal */
	public const RESET_TO_DEFAULTS = 'reset_to_defaults';

	/** @internal */
	public const SAVE_TAB = 'save_tab';

	/** @internal */
	public const SET_INSTANCE_ID = 'setInstanceId';

	/** @internal */
	public const SETTINGS = 'settings';

	/** @internal */
	public const SETTINGS_SAVED = 'settings_saved';

	/** @internal */
	public const BEFORE_SETTINGS_SAVE = 'before_settings_save';

	// =========================================================================
	// INTERNAL — Validation & Checklist
	// =========================================================================

	/** @internal */
	public const CHECKLIST_CHECKBOX_FIELDS = 'checklist_checkbox_fields';

	/** @internal */
	public const CHECKLIST_ITEMS = 'checklist_items';

	/** @internal */
	public const CHECKLIST_VALIDATORS = 'checklist_validators';

	/** @internal */
	public const LOAD_CHECKLIST_SETTINGS = 'load_checklist_settings';

	/** @internal */
	public const SETUP_CHECKLIST = 'setup_checklist';

	/** @internal */
	public const RUN_PRODUCT_AUDIT = 'run_product_audit';

	/** @internal */
	public const TEST_CONFIGURATION = 'test_configuration';

	/** @internal */
	public const VALIDATE_TAB = 'validate_tab';

	/** @internal */
	public const VALIDATION_ERROR_ = 'validation_error_';

	/** @internal */
	public const VALIDATION_ERRORS = 'validationErrors';

	// =========================================================================
	// INTERNAL — Assets
	// =========================================================================

	/** @internal */
	public const BOXES_FIELD = 'boxes_field';

	/** @internal */
	public const BOXES_HTML = 'boxes_html';

	/** @internal */
	public const SERVICES_FIELD = 'services_field';

	/** @internal */
	public const SERVICES_HTML = 'services_html';

	/**
	 * Build the full hook name for a shipping method.
	 *
	 * @param string $id   Shipping-method ID (e.g. `wc_shippo_shipping`).
	 * @param string $hook Hook suffix — use one of the class constants.
	 * @return string Full hook name, e.g. `wc_shippo_shipping_getServices`.
	 */
	public static function forMethod(string $id, string $hook): string
	{
		return $id . '_' . $hook;
	}
}
