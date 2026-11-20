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

namespace OneTeamSoftware\WC\Shipping;

use OneTeamSoftware\Cache\CacheInterface;
use OneTeamSoftware\Cache\KeyGeneratorInterface;
use OneTeamSoftware\LazyClassProxy\LazyClassProxy;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\AdapterInterface;
use OneTeamSoftware\UnitConverter\DimensionConverter;
use OneTeamSoftware\UnitConverter\WeightConverter;
use OneTeamSoftware\WC\Parcel\PackerInterface;
use OneTeamSoftware\WC\Shipping\Builder\ShipmentBuilder;
use OneTeamSoftware\WC\Shipping\Form\SettingsForm;
use OneTeamSoftware\WC\Shipping\Hooks\HookNames;
use OneTeamSoftware\WC\Shipping\ParcelInfoFormatter\ParcelInfoFormatter;
use OneTeamSoftware\WC\Shipping\RatesFormatter\RatesFormatter;
use OneTeamSoftware\WP\Admin\Notices\Notices;

class ShippingMethod extends AbstractShippingMethod
{
	protected ?Plugin $plugin;

	protected string $pluginPath;

	protected string $version;

	protected AdapterInterface $adapter;

	protected CacheInterface $cache;

	protected KeyGeneratorInterface $keyGenerator;

	protected ApiRatesFinder $ratesFinder;

	protected PackerInterface $parcelPacker;

	protected ShipmentBuilder $shipmentBuilder;

	protected LazyClassProxy $cartProxy;

	protected LazyClassProxy $countriesProxy;

	protected LazyClassProxy $customerProxy;

	protected LazyClassProxy $sessionProxy;

	protected LoggerInterface $logger;

	protected WeightConverter $weightConverter;

	protected DimensionConverter $dimensionConverter;

	protected SettingsForm $settingsForm;

	protected PackagePropertiesBuilder $packagePropertiesBuilder;

	protected RatesFilter $ratesFilter;

	protected RatesFormatter $ratesFormatter;

	protected RatesMerger $ratesMerger;

	protected RateMetaDataBuilder $rateMetaDataBuilder;

	protected ParcelInfoFormatter $parcelInfoFormatter;

	/**
	 * constructor
	 *
	 * @param int $instance_id
	 */
	public function __construct(int $instance_id = 0)
	{
		$this->plugin = null;

		$plugin = Plugin::getInstance($this->getPluginId());
		if (is_null($plugin)) {
			return;
		}

		parent::__construct($instance_id);

		$this->instance_id = $instance_id;
		$this->plugin = $plugin;
		$this->id = $plugin->getPluginId();
		$this->pluginPath = $plugin->getPluginPath();
		$this->version = $plugin->getVersion();
		$this->adapter = $plugin->getAdapter();
		$this->cache = $plugin->getCache();
		$this->keyGenerator = $plugin->getKeyGenerator();
		$this->method_title = $plugin->getTitle();
		$this->method_description = $plugin->getDescription();
		$this->logger = $plugin->getLogger();
		$this->weightConverter = $plugin->getWeightConverter();
		$this->dimensionConverter = $plugin->getDimensionConverter();
		$this->parcelPacker = $plugin->getParcelPacker();
		$this->shipmentBuilder = $plugin->getShipmentBuilder();
		$this->supports = [
			'settings',
		];

		$this->settingsForm = new SettingsForm($this->id, $plugin->getLogExporter(), $plugin->getPluginPath());
		$this->ratesMerger = new RatesMerger();
		$this->rateMetaDataBuilder = new RateMetaDataBuilder();

		$this->cartProxy = new LazyClassProxy('WC_Cart', WC()->cart);
		$this->countriesProxy = new LazyClassProxy('WC_Countries', WC()->countries);
		$this->customerProxy = new LazyClassProxy('WC_Customer', WC()->customer);
		$this->sessionProxy = new LazyClassProxy(
			apply_filters('woocommerce_session_handler', 'WC_Session_Handler'),
			WC()->session
		);

		$this->init();
	}

	/**
	 * includes scripts
	 *
	 * @return void
	 */
	public function enqueueScripts(): void
	{
		if (!$this->isSettingsPage()) {
			return;
		}

		// AssetFallbackHooks swaps .min ↔ unminified at runtime based on SCRIPT_DEBUG/WP_DEBUG.
		$pluginFile = $this->pluginPath;

		wp_register_style(
			$this->id . '-switchify',
			plugins_url('assets/css/switchify.min.css', $pluginFile),
			[],
			$this->version
		);
		wp_enqueue_style($this->id . '-switchify');

		wp_register_script(
			$this->id . '-switchify',
			plugins_url('assets/js/switchify.min.js', $pluginFile),
			['jquery'],
			$this->version
		);
		wp_enqueue_script($this->id . '-switchify');

		// Load notice assets from the php-wp-admin-notices library.
		// Guard against an older copy of the shared Notices class being
		// loaded first by another OneTeamSoftware plugin: php-wp-admin-notices
		// is bundled independently by each plugin and is not version-guarded,
		// so a stale copy (pre-enqueueAssets, < 1.0.17) loaded before this
		// plugin would make the static call below fatal the settings page.
		// Degrade gracefully instead of crashing.
		if (method_exists(Notices::class, 'enqueueAssets')) {
			Notices::enqueueAssets(
				$pluginFile,
				$this->version,
				$this->id
			);
		}

		wp_register_style(
			$this->id . '-shippingmethod',
			plugins_url('assets/css/ShippingMethod.min.css', $pluginFile),
			['wp-jquery-ui-dialog', $this->id . '-notices'],
			$this->version
		);
		wp_enqueue_style($this->id . '-shippingmethod');

		wp_register_script(
			$this->id . '-shippingmethod',
			plugins_url('assets/js/ShippingMethod.min.js', $pluginFile),
			['jquery', 'jquery-blockui', 'jquery-ui-dialog'],
			$this->version
		);
		wp_enqueue_script($this->id . '-shippingmethod');

		wp_register_script(
			$this->id . '-carriertoggle',
			plugins_url('assets/js/CarrierToggle.min.js', $pluginFile),
			['jquery'],
			$this->version
		);
		wp_enqueue_script($this->id . '-carriertoggle');
	}

	/**
	 * returns PRO feature suffix
	 *
	 * @return string
	 */
	protected function getProFeatureSuffix(): string
	{
		$proFeatureSuffix = sprintf(
			' <strong>(%s <a href="%s" target="_blank">%s</a>)</strong>',
			__('Requires', $this->id),
			'https://1teamsoftware.com/product/' . preg_replace('/wc/', 'woocommerce', $this->id) . '-pro/',
			__('PRO Version', $this->id)
		);

		return $proFeatureSuffix;
	}

	/**
	 * returns PRO feature attribues for fields
	 *
	 * @return array
	 */
	protected function getProFeatureAttributes(): array
	{
		$proFeatureAttributes = [
			'disabled' => 'yes'
		];

		return $proFeatureAttributes;
	}

	/**
	 * initializes shipping method
	 *
	 * @return void
	 */
	protected function init(): void
	{
		if (!function_exists('is_plugin_active')) {
			require_once(ABSPATH . '/wp-admin/includes/plugin.php');
		}

		$this->initRatesFilter();
		$this->initRatesFormatter();
		$this->initPackagePropertiesBuilder();

		do_action(HookNames::forMethod($this->id, HookNames::SET_INSTANCE_ID), $this->instance_id);

		// Load the settings API
		$this->initFormFields(); // This is part of the settings API. Override the method to add your own settings
		$this->init_settings(); // This is part of the settings API. Loads settings you previously init.

		$this->enqueueScripts();

		// Save settings in admin if you have any defined
		remove_all_actions('woocommerce_update_options_shipping_' . $this->id);
		add_action('woocommerce_update_options_shipping_' . $this->id, function (): void {
			$this->process_admin_options();
		});

		$this->title = $this->get_option('title', $this->method_title);
		$this->enabled = 'yes';

		if (filter_var($this->get_option('shippingZones', 'no'), FILTER_VALIDATE_BOOLEAN)) {
			$this->supports[] = 'shipping-zones';
		}

		$this->initRatesFinder();

		// re-initialize fields so they will be generated according to loaded settings
		$this->initFormFields();
		$this->initParcelPacker();

		$this->parcelInfoFormatter = new ParcelInfoFormatter(
			$this->id,
			$this->settings['dimension_unit'] ?? '',
			$this->settings['weight_unit'] ?? ''
		);
	}

	/**
	 * initializes adapter
	 *
	 * @return void
	 */
	protected function initRatesFinder(): void
	{
		$this->ratesFinder = new ApiRatesFinder($this->id, $this->adapter, $this->shipmentBuilder, $this->logger, $this->get_settings());
	}

	/**
	 * initializes parcel packer
	 *
	 * @return void
	 */
	protected function initParcelPacker(): void
	{
		$this->parcelPacker->setSettings($this->get_settings());
	}

	/**
	 * Defines shipping method settings in ADMIN ui
	 *
	 * @return void
	 */
	protected function initFormFields(): void
	{
		if (!function_exists('is_plugin_active')) {
			require_once(ABSPATH . '/wp-admin/includes/plugin.php');
		}

		$this->instance_form_fields = [];

		$this->settingsForm->setSettings($this->settings);
		$this->settingsForm->setProFeatureSuffix($this->getProFeatureSuffix());
		$this->settingsForm->setProFeatureAttributes($this->getProFeatureAttributes());

		$this->form_fields = $this->settingsForm->getFields();
		$this->form_fields = apply_filters(HookNames::forMethod($this->id, HookNames::INIT_FORM_FIELDS), $this->form_fields);
	}

	/**
	 * tries to fix a give package, if it does not have contents
	 *
	 * @param array $package
	 * @return array
	 */
	protected function tryToFixPackage(array $package): array
	{
		if (false === empty($package) && false === empty($package['contents'])) {
			return $package;
		}

		$this->logger->debug(__FILE__, __LINE__, 'Package contents is empty, lets try to use contents of the cart');

		if (empty($package)) {
			$package = [];
		}

		$package['contents'] = $this->cartProxy->get_cart();

		return $package;
	}

	/**
	 * synchronizes settings between all components
	 *
	 * @return void
	 */
	protected function syncSettings(): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'syncSettings');

		$this->logger->debug(__FILE__, __LINE__, 'General Settings: %s', print_r($this->settings, true));
		if (false === empty($this->instance_id) && is_array($this->instance_settings)) {
			$this->logger->debug(__FILE__, __LINE__, 'Instance Settings: %s', print_r($this->instance_settings, true));
		}

		$settings = $this->get_settings();

		$this->adapter->init($settings)->wait();
		$this->parcelPacker->setSettings($settings);
		$this->packagePropertiesBuilder->setSettings($settings);
		$this->ratesFilter->setSettings($settings);
		$this->ratesFinder->setSettings($settings);
	}

	/**
	 * displays validation errors
	 *
	 * @param array $validationErrors
	 * @return void
	 */
	protected function displayValidationErrors(?array $validationErrors): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'Display Validation Errors');

		if (empty($validationErrors)) {
			return;
		}

		foreach ($validationErrors as $fieldKey => $errors) {
			$fieldLabel = '';
			if ('return_address' === $fieldKey) {
				$fieldLabel = __('Return Address: ', $this->id);
			} elseif ('origin' === $fieldKey) {
				$fieldLabel = __('From Address: ', $this->id);
			} elseif ('destination' === $fieldKey) {
				$fieldLabel = __('To Address: ', $this->id);
			}

			foreach ($errors as $error) {
				wc_add_notice($fieldLabel . $error, 'error');
			}
		}
	}

	/**
	 * finds and returns rates for parcels
	 *
	 * @param array $package
	 * @param array $parcels
	 * @return array
	 */
	protected function findShippingRatesForParcels(array $package, array $parcels): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'findShippingRatesForParcels');

		$rates = [];
		foreach ($parcels as $parcelIdx => $parcel) {
			$this->logger->debug(__FILE__, __LINE__, 'Find shipping rate for parcel #' . $parcelIdx);

			$this->debug(
				sprintf(
					'<br><strong>%s #%s:</strong><br/>%s</br>',
					__('Parcel', $this->id),
					$parcelIdx + 1,
					$this->parcelInfoFormatter->formatParcel($parcel)
				)
			);

			$parcel = $this->prepareParcel($package, $parcel);
			$parcelRates = $this->findShippingRates($package, $parcel);
			if ($parcelIdx > 0) {
				$rates = $this->combineRates($rates, $parcelRates);
			} else {
				$rates = $parcelRates;
			}
		}

		return $rates;
	}

	/**
	 * finds and returns shipping rates for a given package and parcel
	 *
	 * @param array $package
	 * @param array $parcel
	 * @return array
	 */
	protected function findShippingRates(array $package, array $parcel): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'findShippingRates: %s', print_r($parcel, true));

		$this->rateMetaDataBuilder->withParcel($parcel);

		$cacheKey = $this->keyGenerator->getKey($parcel);
		$rates = $this->cache->get($cacheKey);

		$errorMessageCacheKey = $cacheKey . '_errorMessage';
		$errorMessage = $this->cache->get($errorMessageCacheKey);

		$validationErrorsCacheKey = $cacheKey . '_validationErrors';
		$validationErrors = $this->cache->get($validationErrorsCacheKey);

		if (is_array($rates)) {
			$this->logger->debug(__FILE__, __LINE__, 'Cached shipping rates have been found');
		} else {
			$rates = $this->ratesFinder->findShippingRates($parcel);
			$this->cache->set($cacheKey, $rates);

			$errorMessage = $this->ratesFinder->getError();
			$this->cache->set($errorMessageCacheKey, $errorMessage);

			$validationErrors = $this->ratesFinder->getValidationErrors();
			$this->cache->set($validationErrorsCacheKey, $validationErrors);
		}

		if (empty($rates)) {
			$this->logger->debug(__FILE__, __LINE__, 'No shipping rates have been found');
		}

		if (false === empty($errorMessage)) {
			$this->logger->debug(__FILE__, __LINE__, 'Error Message: %s', $errorMessage);
			$this->debug($errorMessage);
		}

		$this->logger->debug(__FILE__, __LINE__, 'Validation Errors: %s', print_r($validationErrors, true));
		$this->sessionProxy->set(HookNames::forMethod($this->id, HookNames::VALIDATION_ERRORS), $validationErrors);

		// we might get here when validateAddress is enabled, but can display rates only when they are enabled
		if (!filter_var($this->get_option('enableLiveShippingRates', 'yes'), FILTER_VALIDATE_BOOLEAN)) {
			return [];
		}

		$anyRatesFound = !empty($rates);
		$rates = $this->prepareShippingRates($rates);

		if ($anyRatesFound && empty($rates)) {
			$this->debug(__('Plugin configuration filters out all the returned rates', $this->id));
			$this->logger->debug(__FILE__, __LINE__, 'Plugin configuration filters out all the returned rates');
		}

		$this->logger->debug(__FILE__, __LINE__, 'Rates: %s', print_r($rates, true));

		return $rates;
	}

	/**
	 * displays debug parcel info
	 *
	 * @param array $parcel
	 * @return void
	 */
	protected function displayDebugParcelInfo(array $parcel): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'Parcel: %s', print_r($parcel, true));

		$parcelInfo = [
			__('Parcel', $this->id) => $parcel['id'],
			__('Length', $this->id) => $parcel['length'],
			__('Width', $this->id) => $parcel['width'],
			__('Height', $this->id) => $parcel['height'],
			__('Weight', $this->id) => $parcel['weight'],
			__('Weight Unit', $this->id) => $parcel['weight_unit'],
			__('Dimension Unit', $this->id) => $parcel['dimension_unit'],
			__('Signature', $this->id) => $parcel['signature'],
			__('Signature Type', $this->id) => $parcel['signature_type'],
			__('Insurance', $this->id) => $parcel['insurance'],
			__('Media Mail', $this->id) => $parcel['mediaMail'],
			__('Vendor ID', $this->id) => $parcel['vendor_id'],
			__('Seller ID', $this->id) => $parcel['seller_id'],
			__('Currency', $this->id) => $parcel['currency'],
			__('Destination', $this->id) => $parcel['destination'],
		];

		$this->logger->debug(__FILE__, __LINE__, 'Parcel Info: %s', print_r($parcelInfo, true));
	}

	/**
	 * returns customer address POSTed by AJAX on checkout page
	 *
	 * @return array
	 */
	protected function getCustomerAddress(): array
	{
		$address = [];
		$data = [];

		// try to get AJAX update order review on checkout,
		// so we can use full customer's address for precise rate estimates
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce core verifies the update_order_review nonce upstream; no plugin nonce exists on this request
		if (false === empty($_POST['post_data'])) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- see above; parse_str output is consumed key by key
			parse_str(wp_unslash($_POST['post_data']), $data);

			// make sure that we have sanitized the input
			if (empty($data)) {
				$data = [];
			} else {
				$data = wc_clean($data);
			}

			$this->logger->debug(__FILE__, __LINE__, 'Posted data: %s', print_r($data, true));
		}

		$fieldsMap = [
			'first_name' => 'name',
			'last_name' => 'name',
			'company' => 'company',
			'address_1' => 'address',
			'address_2' => 'address_2',
			'city' => 'city',
			'postcode' => 'postcode',
			'state' => 'state',
			'country' => 'country',
			'phone' => 'phone',
			'email' => 'email'
		];

		foreach ($fieldsMap as $field => $toKey) {
			$value = null;

			if (false === empty($data["shipping_{$field}"])) {
				$value = sanitize_text_field($data["shipping_{$field}"]);
			} elseif (false === empty($data["billing_{$field}"])) {
				$value = sanitize_text_field($data["billing_{$field}"]);
			} else {
				/** @var mixed $value */
				$value = call_user_func([$this->customerProxy, "get_shipping_{$field}"]);
				if (empty($value)) {
					$value = call_user_func([$this->customerProxy, "get_billing_{$field}"]);
				}
			}

			if (false === empty($value)) {
				if (empty($address[$toKey])) {
					$address[$toKey] = '';
				} else {
					$address[$toKey] .= ' ';
				}

				$address[$toKey] .= $value;
			}
		}

		if (empty($address['name'])) {
			$address['name'] = 'N/A';
		}

		if (empty($address['phone'])) {
			$address['phone'] = '10000000000';
		}

		$this->logger->debug(__FILE__, __LINE__, 'getCustomerAddress -> %s', print_r($address, true));

		return $address;
	}

	/**
	 * prepares parcel for a quote
	 *
	 * @param array $package
	 * @param array $parcel
	 * @return array
	 */
	protected function prepareParcel(array $package, array $parcel): array
	{
		$vendorId = 0;
		if (false === empty($package['seller_id'])) {
			$vendorId = $package['seller_id'];
		} elseif (false === empty($package['vendor_id'])) {
			$vendorId = $package['vendor_id'];
		}

		$parcel['vendor_id'] = $parcel['seller_id'] = $vendorId;
		$parcel['signature'] = $package['signature'] ?? 'no';
		$parcel['signature_type'] = $package['signature_type'] ?? '';
		$parcel['insurance'] = $this->get_option('insurance', 'no');
		$parcel['mediaMail'] = $package['mediaMail'] ?? 'exclude';
		$parcel['destination'] = $package['destination'] ?? [];

		$customerAddress = $this->getCustomerAddress();
		foreach ($parcel['destination'] as $key => $value) {
			if (false === empty($value)) {
				$customerAddress[$key] = $value;
			}
		}
		$parcel['destination'] = $customerAddress;
		$parcel['currency'] = apply_filters(HookNames::forMethod($this->id, HookNames::GET_DEFAULT_CURRENCY), '');

		return $parcel;
	}

	/**
	 * combines rates
	 *
	 * @param array $rates
	 * @param array $parcelRates
	 * @return array
	 */
	protected function combineRates(array $rates, array $parcelRates): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'combineRates');

		$rates = $this->ratesMerger->merge($rates, $parcelRates);

		$this->logger->debug(__FILE__, __LINE__, 'Combined Rates: %s', print_r($rates, true));

		return $rates;
	}

	/**
	 * prepare shipping rates
	 *
	 * @param array $rates
	 * @return array
	 */
	protected function prepareShippingRates(array $rates): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'prepareShippingRates');

		$rates = $this->ratesFilter->filter($rates);
		$rates = $this->ratesFormatter->format($rates);

		foreach ($rates as $service => &$rate) {
			$rate['meta_data'] = $this->rateMetaDataBuilder->withService($service)->build();
		}

		return $rates;
	}

	/**
	 * validates given settings
	 *
	 * @param array $settings
	 * @return boolean
	 */
	protected function validate(array $settings): bool
	{
		$errors = [];

		if (empty($this->instance_id)) {
			$validators = $this->plugin->getValidatorsFactory()->createValidatorsForSave();
			$errors = $validators->getErrors($settings);
		}

		if (false === empty($errors)) {
			$this->errors = array_merge(
				[
					sprintf(
						'<strong>%s %s</strong>',
						$this->adapter->getName(),
						__('Messages', $this->id)
					)
				],
				$this->errors ?? [],
				$errors
			);
		}

		return true;
	}

	/**
	 * initialized package properties builder
	 *
	 * @return void
	 */
	protected function initPackagePropertiesBuilder(): void
	{
		$this->packagePropertiesBuilder = new PackagePropertiesBuilder($this->logger);
	}

	/**
	 * initializes rates filter
	 *
	 * @return void
	 */
	protected function initRatesFilter(): void
	{
		$this->ratesFilter = new RatesFilter($this->logger);
	}

	/**
	 * initializes rates formatter
	 *
	 * @return void
	 */
	protected function initRatesFormatter(): void
	{
		$this->ratesFormatter = new RatesFormatter($this->logger);
	}

	/**
	 * helper method to display debug messages in the cart
	 *
	 * @param string $message
	 * @param string $type
	 * @return void
	 */
	protected function debug(string $message, string $type = 'notice'): void
	{
		if (
			filter_var($this->settings['debug'] ?? 'no', FILTER_VALIDATE_BOOLEAN) &&
			current_user_can('manage_woocommerce')
		) {
			wc_add_notice(sprintf('%s: %s', $this->method_title, $message), $type);
		}
	}

	/**
	 * returns plugin ID from a self class name
	 *
	 * @return string
	 */
	protected function getPluginId(): string
	{
		$classNameParts = explode('_', get_class($this), 2);

		return str_replace('_', '-', $classNameParts[1] ?? '');
	}

	/**
	 * returns true when it is settings page
	 *
	 * @return boolean
	 */
	private function isSettingsPage(): bool
	{
		if (false === is_admin()) {
			return false;
		}

		$isSettingsPage = false;

		if (0 === $this->instance_id) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page detection
			if (
				isset($_GET['page']) &&
				isset($_GET['section']) &&
				'wc-settings' === sanitize_text_field(wp_unslash($_GET['page'])) &&
				$this->id === sanitize_text_field(wp_unslash($_GET['section']))
			) {
				$isSettingsPage = true;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page detection
		} elseif (absint(wp_unslash($_GET['instance_id'] ?? 0)) === $this->instance_id) {
			$isSettingsPage = true;
		}

		return $isSettingsPage;
	}

	/**
	 * initialized settings
	 *
	 * @return void
	 */
	// @codingStandardsIgnoreLine
	public function init_settings()
	{
		$this->settings = (array)apply_filters(HookNames::forMethod($this->id, HookNames::GET_PLUGIN_SETTINGS), []);
		if (empty($this->settings)) {
			parent::init_settings();
		}
	}

	/**
	 * Returns settings with external configuration applied on top.
	 * External values always win, even over zone instance overrides.
	 *
	 * @return array
	 */
	// @codingStandardsIgnoreLine
	public function get_settings()
	{
		$settings = parent::get_settings();

		// Re-apply static settings only when instance settings are active,
		// to ensure static values win over zone-level overrides.
		// For non-zone context, loadSettings() already merged static settings.
		if (!empty($this->instance_id)) {
			$staticSettingsManager = $this->plugin !== null ? $this->plugin->getStaticSettingsManager() : null;
			if ($staticSettingsManager !== null) {
				$settings = $staticSettingsManager->mergeWithStaticSettings($settings);
			}
		}

		return $settings;
	}

	/**
	 * initialized instance settings
	 *
	 * @return void
	 */
	// @codingStandardsIgnoreLine
	public function init_instance_settings()
	{
		if (filter_var($this->settings['shippingZones'] ?? 'no', FILTER_VALIDATE_BOOLEAN)) {
			parent::init_instance_settings();
		} else {
			$this->instance_settings = [];
		}
	}

	/**
	 * Is this method available?
	 *
	 * @param array $package Package.
	 * @return bool
	 */
	// @codingStandardsIgnoreLine
	public function is_available($package) // no type hints to match woocommerce definition
	{
		$this->logger->debug(__FILE__, __LINE__, 'is_available');

		$package = $this->tryToFixPackage((array)$package);
		if (empty($package['contents'])) {
			$this->logger->debug(__FILE__, __LINE__, 'Package contents is still empty, so we can not continue');

			return false;
		}

		$this->syncSettings();

		$isAvailable = false;
		if (
			filter_var($this->get_option('enableLiveShippingRates', 'yes'), FILTER_VALIDATE_BOOLEAN) ||
			filter_var($this->get_option('validateAddress', 'no'), FILTER_VALIDATE_BOOLEAN)
		) {
			$isAvailable = true;
		}

		$isAvailable = apply_filters(
			'woocommerce_shipping_' . HookNames::forMethod($this->id, HookNames::IS_AVAILABLE),
			$isAvailable,
			$package,
			$this
		);

		$this->logger->debug(__FILE__, __LINE__, 'Is shipping method available? ' . ($isAvailable ? 'yes' : 'no'));

		return $isAvailable;
	}

	/**
	 * calculates shipping
	 *
	 * @param array $package
	 * @return void
	 */
	// @codingStandardsIgnoreLine
	public function calculate_shipping($package = array()) // no type hints to match woocommerce definition
	{
		// @codingStandardsIgnoreLine
		$this->logger->debug(__FILE__, __LINE__, $this->method_title . ' - Calculate Shipping, Instance ID ' . $this->instance_id . ', weight unit: ' . ($this->settings['weight_unit'] ?? '') . ', dimension unit: ' . ($this->settings['dimension_unit'] ?? ''));

		$package = $this->tryToFixPackage((array)$package);
		if (empty($package['contents'])) {
			$this->logger->debug(__FILE__, __LINE__, 'Package contents is still empty, so we can not continue');

			return;
		}

		$package += $this->packagePropertiesBuilder->getPackageProperties($package['contents']);

		// @codingStandardsIgnoreLine
		$this->logger->debug(__FILE__, __LINE__, 'Destination of the package: %s', print_r($package['destination'], true));

		$parcels = $this->parcelPacker->pack($package['contents']);

		$this->logger->debug(__FILE__, __LINE__, 'Number of parcels: ' . count($parcels));

		$rates = $this->findShippingRatesForParcels($package, $parcels);

		foreach ($rates as $rate) {
			// we need to add plugin ID because woocommerce blocks now expects it in the blocks checkout
			$rate['id'] = $this->id . ':' . $rate['id'];

			$this->logger->debug(__FILE__, __LINE__, 'Add rate: %s', print_r($rate, true));
			$this->add_rate($rate);
		}
	}
}
