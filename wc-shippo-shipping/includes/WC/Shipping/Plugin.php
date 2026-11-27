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

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use OneTeamSoftware\Cache\Cache;
use OneTeamSoftware\Cache\CacheInterface;
use OneTeamSoftware\Cache\KeyGenerator;
use OneTeamSoftware\Cache\KeyGeneratorInterface;
use OneTeamSoftware\LazyClassProxy\LazyClassProxy;
use OneTeamSoftware\Packages\GuzzleHttp\Client as GuzzleHttpClient;
use OneTeamSoftware\Parcel\Fitter;
use OneTeamSoftware\Parcel\SingleItemPacker;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\AdapterInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\Client;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\ClientInterface;
use OneTeamSoftware\UnitConverter\DimensionConverter;
use OneTeamSoftware\UnitConverter\WeightConverter;
use OneTeamSoftware\WC\Admin\LogExporter\LogExporter;
use OneTeamSoftware\WC\Logger\Logger;
use OneTeamSoftware\WC\Parcel\PackerInterface;
use OneTeamSoftware\WC\Parcel\SimpleParcelPacker;
use OneTeamSoftware\WC\Shipping\Builder\AddressBuilder;
use OneTeamSoftware\WC\Shipping\Builder\DimensionsBuilder;
use OneTeamSoftware\WC\Shipping\Builder\FormSettingsBuilder;
use OneTeamSoftware\WC\Shipping\Builder\ItemAlterer;
use OneTeamSoftware\WC\Shipping\Builder\ItemBuilder;
use OneTeamSoftware\WC\Shipping\Builder\ItemsAlterer;
use OneTeamSoftware\WC\Shipping\Builder\ItemsBuilder;
use OneTeamSoftware\WC\Shipping\Builder\ParcelBuilder;
use OneTeamSoftware\WC\Shipping\Builder\ShipmentBuilder;
use OneTeamSoftware\WC\Shipping\Builder\WeightBuilder;
use OneTeamSoftware\WC\Shipping\Configuration\StaticSettingsManager;
use OneTeamSoftware\WC\Shipping\Configuration\StaticSettingsManagerInterface;
use OneTeamSoftware\WC\Shipping\Form\SettingsForm as FormSettingsForm;
use OneTeamSoftware\WC\Shipping\Helper\CredentialFieldsHelper;
use OneTeamSoftware\WC\Shipping\Hooks\Adapter as AdapterHooks;
use OneTeamSoftware\WC\Shipping\Hooks\HookNames;
use OneTeamSoftware\WC\Shipping\Hooks\ProductIdentifierFieldHooks;
use OneTeamSoftware\WC\Shipping\Hooks\SettingsForm as SettingsFormHooks;
use OneTeamSoftware\WC\Shipping\Hooks\StaticSettingsHooks;
use OneTeamSoftware\WC\Shipping\SetupValidation\SetupValidationAjax;
use OneTeamSoftware\WC\Shipping\Validator\Boxes\ProductsValidator;
use OneTeamSoftware\WC\Shipping\Validator\ValidatorsFactory;
use OneTeamSoftware\WP\Admin\OneTeamSoftware;
use OneTeamSoftware\WP\AssetFallback\AssetFallbackHooks;
use OneTeamSoftware\WP\Cache\Storage\Transient;
use OneTeamSoftware\WP\FormSectionValidator\FormSectionValidatorAjax;
use WC_Order;
use WC_Shipping_Zone;
use WC_Shipping_Zones;
use WP_CLI;
use WP_Error;

class Plugin
{
	/**
	 * @var Plugin[]
	 */
	protected static array $instances = [];

	protected string $id;

	protected string $mainMenuId;

	protected string $adapterName;

	protected string $title;

	protected string $description;

	protected string $optionKey;

	/**
	 * @var mixed[]
	 */
	protected array $settings;

	/**
	 * @var mixed[]
	 */
	protected array $defaultSettings;

	/**
	 * @var mixed[]
	 */
	protected array $pluginSettings;

	protected string $pluginPath;

	protected string $version;

	protected ?AdapterInterface $adapter;

	protected ?AdapterHooks $adapterHooks;

	protected ?SettingsFormHooks $settingsFormHooks;

	protected Logger $logger;

	protected LazyClassProxy $cartProxy;

	protected LazyClassProxy $sessionProxy;

	protected Cache $cache;

	protected KeyGeneratorInterface $keyGenerator;

	protected GuzzleHttpClient $httpClient;

	protected ClientInterface $client;

	protected WeightConverter $weightConverter;

	protected DimensionConverter $dimensionConverter;

	protected LogExporter $logExporter;

	protected string $weightUnit;

	protected string $dimensionUnit;

	protected string $currency;

	protected ?ItemAlterer $itemAlterer;

	protected ?ItemsAlterer $itemsAlterer;

	protected ?PackerInterface $parcelPacker;

	protected ?AddressBuilder $addressBuilder;

	protected ?DimensionsBuilder $dimensionsBuilder;

	protected ?WeightBuilder $weightBuilder;

	protected ?ItemsBuilder $itemsBuilder;

	protected ?ShipmentBuilder $shipmentBuilder;

	protected ?FormSettingsBuilder $formSettingsBuilder;

	protected ?SetupValidationAjax $setupValidationAjax;

	protected ?StaticSettingsManagerInterface $staticSettingsManager = null;

	protected ?StaticSettingsHooks $staticSettingsHooks;

	/**
	 * @var callable
	 */
	protected $onPluginsLoaded;

	/**
	 * Whether boot() has already run (guards against a double `init`).
	 */
	protected bool $booted = false;

	/**
	 * returns instance of a plugin by its ID
	 *
	 * @param string $id
	 * @return Plugin
	 */
	public static function getInstance(string $id): ?Plugin
	{
		return self::$instances[$id] ?? null;
	}

	/**
	 * constructor
	 *
	 * @param string $pluginPath
	 * @param string $adapterName
	 * @param string $description
	 * @param string $version
	 * @param callable $onPluginsLoaded
	 */
	public function __construct(
		string $pluginPath,
		string $adapterName,
		string $description,
		string $version,
		callable $onPluginsLoaded
	) {
		$this->id = str_replace('-pro', '', basename($pluginPath, '.php'));
		$this->pluginPath = $pluginPath;
		$this->adapterName = $adapterName;
		$this->description = $description;
		$this->version = $version;
		$this->optionKey = sprintf('woocommerce_%s_settings', $this->id);
		$this->settings = [];
		$this->defaultSettings = [];
		$this->pluginSettings = [];

		$this->mainMenuId = 'oneteamsoftware';
		$this->adapter = null;
		$this->adapterHooks = null;
		$this->settingsFormHooks = null;
		$this->logger = new Logger($this->id);
		// initialize proxies so we will always have something to work with
		$this->cartProxy = new LazyClassProxy('stdClass');
		$this->sessionProxy = new LazyClassProxy('stdClass');

		$this->cache = new Cache(new Transient());
		// The key generator MUST be suffixed with the plugin id: its keys cache
		// carrier responses (rates, services), and a bare content hash is
		// identical across every carrier quoting the same package. Two carrier
		// plugins active on one site then read each other's cached rates - a
		// Stallion quote returned Chit Chats services verbatim from cache, with
		// no HTTP call to the Stallion API at all (#366). Existing caches keyed
		// without the suffix become unreachable orphans and expire on their own.
		$this->keyGenerator = new KeyGenerator($this->id);
		$this->httpClient = new GuzzleHttpClient([
			'http_errors' => false,
			//	'proxy' => 'socks4://192.168.120.96:1080',
		]);
		$this->client = new Client($this->httpClient, $this->logger);
		$this->weightUnit = get_option('woocommerce_weight_unit') ?: 'kg';
		$this->dimensionUnit = get_option('woocommerce_dimension_unit') ?: 'cm';
		// The entries construct at init:8, after WooCommerce has booted, but a
		// caller that constructs earlier would see get_woocommerce_currency()
		// return bool, and assigning that to this typed property is a fatal that
		// takes the whole site down. Same falsy-guard the get_option reads above
		// already use.
		$currency = function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : '';
		$this->currency = is_string($currency) && $currency !== '' ? $currency : 'USD';
		$this->weightConverter = new WeightConverter($this->weightUnit);
		$this->dimensionConverter = new DimensionConverter($this->dimensionUnit);
		$this->logExporter = new LogExporter($this->id, get_class($this));
		$this->parcelPacker = null;
		$this->itemAlterer = null;
		$this->itemsAlterer = null;
		$this->addressBuilder = null;
		$this->dimensionsBuilder = null;
		$this->weightBuilder = null;
		$this->itemsBuilder = null;
		$this->shipmentBuilder = null;
		$this->formSettingsBuilder = null;
		$this->setupValidationAjax = null;
		$this->staticSettingsHooks = null;
		$this->onPluginsLoaded = $onPluginsLoaded;

		self::$instances[$this->id] = $this;
	}

	/**
	 * returns reference to the adapter
	 *
	 * Returns null when the adapter has not been initialized yet, e.g. on an
	 * unconfigured store or before the plugin has fully booted. Callers must
	 * handle the null case.
	 *
	 * @return AdapterInterface|null
	 */
	public function getAdapter(): ?AdapterInterface
	{
		return $this->adapter;
	}

	/**
	 * returns reference to the cache
	 *
	 * @return Cache
	 */
	public function getCache(): CacheInterface
	{
		return $this->cache;
	}

	/**
	 * returns reference to the key generator
	 *
	 * @return KeyGeneratorInterface
	 */
	public function getKeyGenerator(): KeyGeneratorInterface
	{
		return $this->keyGenerator;
	}

	/**
	 * returns reference to the logger
	 *
	 * @return Logger
	 */
	public function getLogger(): Logger
	{
		return $this->logger;
	}

	/**
	 * returns reference to the weight converter
	 *
	 * @return WeightConverter
	 */
	public function getWeightConverter(): WeightConverter
	{
		return $this->weightConverter;
	}

	/**
	 * returns reference to the dimensions converter
	 *
	 * @return DimensionConverter
	 */
	public function getDimensionConverter(): DimensionConverter
	{
		return $this->dimensionConverter;
	}

	/**
	 * returns reference to the log exporter
	 *
	 * @return LogExporter
	 */
	public function getLogExporter(): LogExporter
	{
		return $this->logExporter;
	}

	/**
	 * returns reference to the parcel packer
	 *
	 * @return PackerInterface
	 */
	public function getParcelPacker(): PackerInterface
	{
		return $this->parcelPacker;
	}

	/**
	 * returns reference to the shipment builder
	 *
	 * @return ShipmentBuilder
	 */
	public function getShipmentBuilder(): ShipmentBuilder
	{
		return $this->shipmentBuilder;
	}

	/**
	 * returns plugin's ID
	 *
	 * @return string
	 */
	public function getPluginId(): string
	{
		return $this->id;
	}

	/**
	 * Get the CLI command namespace for this plugin.
	 * Uses hyphens (plugin slug format) for WP-CLI command names,
	 * unlike getPluginId() which returns underscores for hook names.
	 *
	 * @return string
	 */
	public function getCommandNamespace(): string
	{
		return str_replace('_', '-', $this->id);
	}

	/**
	 * Returns plugin settings
	 *
	 * @return array<string, mixed>
	 */
	public function getSettings(): array
	{
		return $this->settings;
	}

	/**
	 * returns plugin's title
	 *
	 * @return string
	 */
	public function getTitle(): string
	{
		return $this->title;
	}

	/**
	 * returns plugin's description
	 *
	 * @return string
	 */
	public function getDescription(): string
	{
		return $this->description;
	}

	/**
	 * returns plugin's path
	 *
	 * @return string
	 */
	public function getPluginPath(): string
	{
		return $this->pluginPath;
	}

	/**
	 * returns plugin's version
	 *
	 * @return string
	 */
	public function getVersion(): string
	{
		return $this->version;
	}

	/**
	 * returns true when license is activated
	 *
	 * @return boolean
	 */
	public function isActivated(): bool
	{
		return false;
	}

	/**
	 * Returns true when this is the PRO version of the plugin
	 *
	 * Base plugin returns false. PRO version overrides to return true.
	 *
	 * @return boolean
	 */
	public function isProVersion(): bool
	{
		return false;
	}

	/**
	 * Get the validators factory
	 *
	 * Can be overridden by PRO version to return PRO factory
	 *
	 * @return ValidatorsFactory
	 */
	public function getValidatorsFactory(): ValidatorsFactory
	{
		return new ValidatorsFactory($this);
	}

	/**
	 * registers hooks required for plugin to work
	 *
	 * @return void
	 */
	public function register(): void
	{
		if (!function_exists('is_plugin_active')) {
			require_once(ABSPATH . 'wp-admin/includes/plugin.php');
		}

		// do not register when WooCommerce is not enabled
		if (!is_plugin_active('woocommerce/woocommerce.php')) {
			return;
		}

		// Declare High-Performance Order Storage (HPOS) compatibility. Order data is
		// accessed exclusively through the WooCommerce CRUD API (wc_get_order /
		// $order->get_meta() / ->save()); the only raw wp_posts/wp_postmeta queries
		// target products, which stay in wp_posts regardless of HPOS.
		// The before_woocommerce_init listener below is a mixed-version backstop.
		// Current entry files register() at init:8, after WooCommerce has fired
		// `before_woocommerce_init`, and declare HPOS themselves at include time,
		// so for them it never fires. It stays for older released carriers that
		// register() at plugins_loaded and share this framework copy (the
		// framework is unprefixed and the first copy loaded wins, #600). Declared
		// before the pro-active bail below so any active plugin file declares
		// itself even during a transient free+pro overlap.
		//
		// Subscribed in register() (init:8 for current entries) rather than from
		// onInit(): the ability-categories action fires on the categories
		// registry's first touch, and a listener added after that touch would
		// miss it.
		$this->registerMcpAbilityCategory();

		$pluginPath = $this->pluginPath;
		add_action('before_woocommerce_init', function () use ($pluginPath): void {
			if (class_exists('\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil')) {
				FeaturesUtil::declare_compatibility('custom_order_tables', $pluginPath, true);
			}
		});

		$proPluginName = preg_replace('/(\.php|\/)/i', '-pro\\1', plugin_basename($this->pluginPath));
		if (is_plugin_active($proPluginName)) {
			return;
		}

		// Subscribe the MCP abilities HERE, in register() at init:8 - not from
		// onInit() at init:9. Core refuses ability registration after
		// wp_abilities_api_init has fired, and that action fires lazily at the
		// FIRST registry read: a subscription added after that read never fires
		// and every ability silently vanishes (#358). Registry readers such as
		// AI Gateway read at init or later (PHP-421), so init:8 is in time.
		// initMcp() only constructs the integration and adds the action - the
		// handlers execute long after boot completes.
		$this->initMcp();

		// Defer the entire boot to `init`. The plugin builds translated strings
		// (adapter Types/Form) while wiring itself up; doing that at file-include
		// time (pre-plugins_loaded) triggers WordPress 6.7's "translation loading
		// triggered too early" notice. `init` is the first hook where translations
		// are safe AND WooCommerce is fully loaded, so booting there lets us use
		// plain __() everywhere with no early-translation workaround.
		//
		// Priority 9 keeps our boot before the default init consumers (10) so the
		// shipping method / hooks are wired before anything on `init` needs them.
		add_action('init', [$this, 'onInit'], 9, 0);
	}

	/**
	 * Handles the `init` hook: loads the text domain, builds the adapter, wires
	 * all hooks and registers the shipping method. Deferred here (see register())
	 * so every __() call it makes happens after WordPress is ready to translate.
	 *
	 * Folds in the work that previously ran on the separate `plugins_loaded` hook
	 * (initLazyClassProxies / initSettingsFormHooks / loadSettings) — by `init`
	 * WooCommerce is loaded, so WC()->cart / WC()->session are available.
	 *
	 * @return void
	 */
	public function onInit(): void
	{
		// Guard against a double init: `init` should fire once, but a plugin or
		// test harness firing it again must not re-run registration (the entry
		// point's shipping-method class definition is not redeclare-safe).
		if ($this->booted) {
			return;
		}
		$this->booted = true;

		// Load the text domain FIRST so the __() calls made below resolve to the
		// translated strings rather than caching English.
		$this->loadTextDomain();

		$this->logExporter->register();
		$this->initStaticSettingsManager();
		$this->initAdapter();
		$this->initParcelPacker();
		$this->initBuilders();
		$this->initAdapterHooks();
		$this->initStaticSettingsHooks();
		(new ProductIdentifierFieldHooks($this->id))->register();
		$this->initDefaultSettings();
		$this->loadSettings();
		$this->initCLI();

		// Register Setup Validation AJAX handlers
		$this->setupValidationAjax = new SetupValidationAjax($this);
		$this->setupValidationAjax->register();

		// Bust ProductsValidator's product-count cache when products change
		ProductsValidator::registerCacheInvalidationHooks($this->id);

		// Register Reset to Defaults AJAX handler
		add_action('wp_ajax_' . HookNames::forMethod($this->id, HookNames::RESET_TO_DEFAULTS), [$this, 'ajaxResetToDefaults']);

		// Register asset fallback (swap .min.js <-> .js when preferred version is missing)
		(new AssetFallbackHooks($this->pluginPath))->register();

		if (is_admin()) {
			OneTeamSoftware::instance($this->pluginPath)->register();

			add_action('admin_menu', [$this, 'onAdminMenu']);
		}

		add_filter(
			'plugin_action_links_' . plugin_basename($this->pluginPath),
			[$this, 'onPluginActionLinks'],
			1,
			1
		);

		add_filter('woocommerce_shipping_methods', [$this, 'addShippingMethod']);
		// NOTE: the `<id>_getPluginSettings` filter is NOT registered here. It is
		// the external integration surface that add-ons (label companions,
		// manifests) read to build integrations, which are PRO capabilities. The
		// base/free build never consumes this filter itself (it uses the
		// $this->pluginSettings property directly), so registering it is deferred
		// to PluginPro — free simply does not expose the integration point.
		add_filter(HookNames::forMethod($this->id, HookNames::SERVICE_NAME), [$this, 'getDefaultServiceName'], 1, 2);
		add_filter(HookNames::forMethod($this->id, HookNames::INIT_FORM_FIELDS), [$this, 'setFormFieldDefaults'], 1, 1);
		add_filter(HookNames::forMethod($this->id, HookNames::INIT_INSTANCE_FORM_FIELDS), [$this, 'setFormFieldDefaults'], 1, 1);
		add_action('woocommerce_after_checkout_validation', [$this, 'onCheckoutValidation'], PHP_INT_MAX, 2);
		add_action('woocommerce_checkout_validate_order_before_payment', [$this, 'onStoreApiCheckoutValidation'], PHP_INT_MAX, 2);
		add_filter('woocommerce_billing_fields', [$this, 'setRequiredFields'], 10, 1);
		add_filter('woocommerce_shipping_fields', [$this, 'setRequiredFields'], 10, 1);

		// Previously deferred to a separate `plugins_loaded` hook. We now boot on
		// `init` (which fires after plugins_loaded), so run this work inline —
		// WooCommerce is loaded, so WC()->cart / WC()->session are available.
		$this->onPluginsLoaded();

		// initMcp() runs from register() at init:8: the subscription must predate
		// the registry's lazy first read, which can happen at init:9 before this
		// handler runs.

		// Fires AFTER all wiring (adapter, packer, builders, settings) is complete.
		do_action('wc_shipping_plugin_loaded', $this);
	}

	/**
	 * alters provided form fields to make some fields required
	 *
	 * @param array $fields
	 * @return array
	 */
	public function setRequiredFields(array $fields): array
	{
		if ('yes' !== $this->settings['requireCompanyName']) {
			return $fields;
		}

		if (isset($fields['billing_company'])) {
			$fields['billing_company']['required'] = true;
		}

		if (isset($fields['shipping_company'])) {
			$fields['shipping_company']['required'] = true;
		}

		return $fields;
	}

	/**
	 * validates posted data on checkout
	 *
	 * @param array $postedData
	 * @param WP_Error $checkoutErrors
	 * @return void
	 */
	public function onCheckoutValidation(array $postedData, WP_Error $checkoutErrors): void
	{
		if (!filter_var($this->settings['validateAddress'] ?? 'no', FILTER_VALIDATE_BOOLEAN)) {
			return;
		}

		// by some reason, lazy session proxy is not getting initialized
		$this->initLazyClassProxies();

		$validationErrors = $this->sessionProxy->get(HookNames::forMethod($this->id, HookNames::VALIDATION_ERRORS));
		if (empty($validationErrors)) {
			$validationErrors = [];
		}

		$this->logger->debug(__FILE__, __LINE__, 'onCheckoutValidation: %s', print_r($validationErrors, true));

		foreach ($validationErrors as $fieldKey => $errors) {
			$errorPrefix = '';
			if ($fieldKey === 'return_address') {
				$errorPrefix = __('Return Address:', $this->id);
			} elseif ($fieldKey === 'origin') {
				$errorPrefix = __('From Address:', $this->id);
			} elseif ($fieldKey === 'destination') {
				$errorPrefix = __('Shipping Address:', $this->id);
			}

			foreach ($errors as $idx => $error) {
				$checkoutErrors->add(
					HookNames::forMethod($this->id, HookNames::VALIDATION_ERROR_) . $idx,
					sprintf('<strong>%s</strong> %s', $errorPrefix, $error)
				);
			}
		}
	}

	/**
	 * validates the order placed by block checkout, whose Store API never fires woocommerce_after_checkout_validation
	 *
	 * @param WC_Order $order
	 * @param WP_Error $checkoutErrors
	 * @return void
	 */
	public function onStoreApiCheckoutValidation(WC_Order $order, WP_Error $checkoutErrors): void
	{
		// paying an existing order fires the same hook; the session errors belong to the order block checkout is placing
		if ((int) WC()->session->get('store_api_draft_order', 0) !== $order->get_id()) {
			return;
		}

		$this->onCheckoutValidation([], $checkoutErrors);
	}

	/**
	 * adds WP admin menu
	 *
	 * @return void
	 */
	public function onAdminMenu(): void
	{
		add_submenu_page(
			$this->mainMenuId,
			$this->title,
			$this->title,
			'manage_options',
			'admin.php?page=wc-settings&tab=shipping&section=' . $this->id
		);
	}

	/**
	 * adds a link to the settings in the plugins page
	 *
	 * @param array $links
	 * @return array
	 */
	public function onPluginActionLinks(array $links): array
	{
		$link = sprintf(
			'<a href="%s">%s</a>',
			admin_url('admin.php?page=wc-settings&tab=shipping&section=' . $this->id),
			__('Settings', $this->id)
		);
		array_unshift($links, $link);

		return $links;
	}

	/**
	 * handles plugins_loaded hook
	 *
	 * @return void
	 */
	public function onPluginsLoaded(): void
	{
		$this->initLazyClassProxies();
		$this->initSettingsFormHooks();
		$this->loadSettings();

		if (is_callable($this->onPluginsLoaded)) {
			call_user_func($this->onPluginsLoaded);
		}
	}

	/**
	 * returns plugin settings
	 *
	 * @return array
	 */
	public function getPluginSettings(): array
	{
		return $this->pluginSettings;
	}

	// TODO: consider removing completely
	//public function updateFormFields($formFields)
	//{
	//  return $this->adapter->updateFormFields($formFields);
	//}

	/**
	 * returns default service name
	 *
	 * @param string $name
	 * @param string $service
	 * @return string
	 */
	public function getDefaultServiceName(string $name, string $service): string
	{
		if (empty($name) && $this->adapter) {
			// Defer translation-dependent calls until after init action to avoid early textdomain loading
			if (did_action('init')) {
				$name = $this->adapter->getTypes()->getServices()->getValue($service);
			}
		}

		return $name;
	}

	/**
	 * adds a shipping method to WC
	 *
	 * @param array $methods
	 * @return array
	 */
	public function addShippingMethod(array $methods): array
	{
		$shippingMethodClassName = __NAMESPACE__ . '\\ShippingMethod_' . str_replace('-', '_', $this->id);
		if (class_exists($shippingMethodClassName)) {
			$methods[$this->id] = $shippingMethodClassName;
		}

		return $methods;
	}

	/**
	 * returns default plugin settings
	 *
	 * @return array
	 */
	public function getDefaultSettings(): array
	{
		return $this->defaultSettings;
	}

	/**
	 * Return the static settings manager configured for this plugin instance.
	 *
	 * @return StaticSettingsManagerInterface|null
	 */
	public function getStaticSettingsManager(): ?StaticSettingsManagerInterface
	{
		return $this->staticSettingsManager;
	}

	/**
	 * initializes extra settings form hooks
	 *
	 * @return void
	 */
	public function initSettingsFormHooks(): void
	{
		$this->settingsFormHooks = new SettingsFormHooks($this->id, $this->pluginPath);
		$this->settingsFormHooks->register();

		// Initialize FormSettingsForm for AJAX handlers
		$this->initFormSettingsForm();
	}

	/**
	 * Initializes FormSettingsForm instance and registers AJAX hooks
	 *
	 * @return void
	 */
	public function initFormSettingsForm(): void
	{
		$formSettingsForm = new FormSettingsForm($this->id, $this->logExporter, $this->pluginPath);

		// Register AJAX handler for country/state dropdown functionality
		add_action('wp_ajax_' . HookNames::forMethod($this->id, HookNames::GET_STATES), [$formSettingsForm, 'ajaxGetStates']);

		// Enqueue CountryStateHandler script for country/state dropdown functionality
		add_action('admin_enqueue_scripts', [$formSettingsForm, 'enqueueCountryStateHandler']);
	}

	/**
	 * initializes lazy class proxies
	 *
	 * @return void
	 */
	public function initLazyClassProxies(): void
	{
		// it can't work in the ADMIN or when WC is undefined
		if (is_admin() || !function_exists('WC')) {
			return;
		}

		$this->cartProxy = new LazyClassProxy('WC_Cart', WC()->cart);
		$this->sessionProxy = new LazyClassProxy(
			apply_filters('woocommerce_session_handler', 'WC_Session_Handler'),
			WC()->session
		);
	}

	/**
	 * sets default values to form fields
	 *
	 * @param array $formFields
	 * @return array
	 */
	public function setFormFieldDefaults(array $formFields): array
	{
		foreach ($formFields as $key => &$field) {
			if (isset($this->defaultSettings[$key])) {
				$field['default'] = $this->defaultSettings[$key];
			}
		}

		return $formFields;
	}

	/**
	 * Resets all settings to defaults via AJAX
	 *
	 * Preserves the license key, deletes global and all zone instance settings,
	 * clears validation results, and reloads the page.
	 *
	 * @return void
	 */
	public function ajaxResetToDefaults(): void
	{
		check_ajax_referer(HookNames::forMethod($this->id, HookNames::RESET_TO_DEFAULTS), 'nonce');

		if (!current_user_can('manage_woocommerce')) {
			wp_send_json_error(['message' => __('Unauthorized', $this->id)], 403);
		}

		$settings = (array) get_option($this->optionKey, []);

		// Preserve credentials (license key + API keys) — these are not "settings"
		$integrationFields = apply_filters(HookNames::forMethod($this->id, HookNames::GET_INTEGRATION_FORM_FIELDS), []);
		$preserveKeys = array_merge(
			['licenseKey'],
			array_keys(CredentialFieldsHelper::filterCredentialFields((array) $integrationFields))
		);

		// Reset global settings using cache-delete+delete+add to bypass persistent object cache
		wp_cache_delete($this->optionKey, 'options');
		delete_option($this->optionKey);

		$defaults = $this->getDefaultSettings();
		foreach ($preserveKeys as $preserveKey) {
			if (!empty($settings[$preserveKey])) {
				$defaults[$preserveKey] = $settings[$preserveKey];
			}
		}

		add_option($this->optionKey, $defaults, '', false);

		// Remove shipping method from all zones including zone 0 (Rest of the World)
		$zones = WC_Shipping_Zones::get_zones();
		$restOfWorld = new WC_Shipping_Zone(0);
		$zones[0] = [
			'zone_id' => 0,
			'shipping_methods' => $restOfWorld->get_shipping_methods(),
		];

		foreach ($zones as $zoneData) {
			$zoneId = (int) ($zoneData['zone_id'] ?? 0);
			$zoneObj = new WC_Shipping_Zone($zoneId);
			foreach ($zoneData['shipping_methods'] ?? [] as $method) {
				if ($method->id === $this->id) {
					delete_option($this->id . '_' . (int) $method->instance_id . FormSectionValidatorAjax::RESULTS_OPTION_SUFFIX);
					$zoneObj->delete_shipping_method($method->instance_id);
				}
			}
		}

		// Clear validation results
		delete_option($this->id . FormSectionValidatorAjax::RESULTS_OPTION_SUFFIX);

		set_transient(HookNames::forMethod($this->id, HookNames::SETTINGS_SAVED), true, 10);

		wp_send_json_success();
	}

	/**
	 * Registers the MCP shipping abilities for this carrier.
	 *
	 * Instantiated explicitly (like initCLI) rather than through a top-level
	 * add_action in the integration file: that file is only autoloaded when
	 * something references its class, so a self-registering hook there never
	 * runs and every ability silently fails to register.
	 *
	 * @return void
	 */
	protected function initMcp(): void
	{
		if (!function_exists('wp_register_ability')) {
			return;
		}

		$integration = new Mcp\ShippingIntegration($this, $this->id);

		// Core refuses any registration after wp_abilities_api_init has fired
		// ("Abilities must be registered on the wp_abilities_api_init action"),
		// and the action fires lazily at the FIRST registry read. A subscription
		// added after that read never fires, and registering on the spot is
		// refused: the ONLY working shape is subscribing before the first read.
		// register() calls this at init:8, ahead of readers at init:9 or later.
		add_action('wp_abilities_api_init', static function () use ($integration): void {
			$integration->registerAbilities();
		});
	}

	/**
	 * Subscribes the shared 'shipping' ability category.
	 *
	 * Must be called before `init`: wp_register_ability_category() refuses to run
	 * outside wp_abilities_api_categories_init, and that action fires when the
	 * categories registry is first touched — too early for a listener attached
	 * during init. Without the category every wp_register_ability() call naming
	 * it returns null, silently dropping all shipping abilities.
	 *
	 * @return void
	 */
	protected function registerMcpAbilityCategory(): void
	{
		add_action('wp_abilities_api_categories_init', static function (): void {
			if (wp_has_ability_category('shipping')) {
				return;
			}

			wp_register_ability_category('shipping', [
				'label' => 'Shipping',
				'description' => 'Shipping carrier operations.',
			]);
		});
	}

	/**
	 * Loads the plugin text domain. Called from onInit() (the `init` handler),
	 * the WordPress-recommended place for textdomain loading.
	 *
	 * @return void
	 */
	protected function loadTextDomain(): void
	{
		// Attempt to load plugin textdomain if languages directory exists
		$languagesPath = dirname($this->pluginPath) . '/languages';
		if (is_dir($languagesPath)) {
			$relativeLanguagesPath = dirname(plugin_basename($this->pluginPath)) . '/languages/';
			load_plugin_textdomain($this->id, false, $relativeLanguagesPath);
		}
	}

	/**
	 * Register WP-CLI commands for this plugin.
	 * Called at the end of register() after settings are loaded.
	 * Commands are only registered — execution happens after full WP+WC bootstrap.
	 *
	 * @return void
	 */
	protected function initCLI(): void
	{
		if (!defined('WP_CLI') || !WP_CLI) {
			return;
		}

		$namespace = $this->getCommandNamespace();

		// WP-CLI subcommands are registered by literal name (not as class composites) so the
		// subcommand names survive the obfuscation build, which strips docblocks. A class composite
		// derives subcommand names from method names + the @subcommand docblock; "list" cannot be a
		// method name (reserved word) and relies on @subcommand, so it would otherwise be lost.
		WP_CLI::add_command("{$namespace} status", new CLI\StatusCommand($this));

		$settingsCommand = new CLI\SettingsCommand($this);
		WP_CLI::add_command("{$namespace} settings list", [$settingsCommand, 'listSettings']);
		WP_CLI::add_command("{$namespace} settings get", [$settingsCommand, 'get']);
		WP_CLI::add_command("{$namespace} settings set", [$settingsCommand, 'set']);

		$ratesCommand = new CLI\RatesCommand($this);
		WP_CLI::add_command("{$namespace} rates get", [$ratesCommand, 'get']);
		WP_CLI::add_command("{$namespace} rates quote", [$ratesCommand, 'quote']);

		WP_CLI::add_command("{$namespace} validate", new CLI\ValidateCommand($this));
		WP_CLI::add_command("{$namespace} features", new CLI\FeaturesCommand($this));
		WP_CLI::add_command("{$namespace} services", new CLI\ServicesCommand($this));
		WP_CLI::add_command("{$namespace} glossary", new CLI\GlossaryCommand($this));
		WP_CLI::add_command("{$namespace} zones", new CLI\ZonesCommand($this));
		WP_CLI::add_command("{$namespace} products", new CLI\ProductsCommand($this));
	}

	/**
	 * initializes adapter
	 *
	 * @return void
	 */
	protected function initAdapter(): void
	{
		$adapterClassName = '\\OneTeamSoftware\\ShippingCarrier\\' . $this->adapterName . '\\' . $this->adapterName;

		$this->adapter = new $adapterClassName(
			$this->id,
			$this->client,
			$this->logger,
			$this->keyGenerator,
			$this->cache
		);

		$this->title = sprintf(__('%s Shipping', $this->id), $this->adapter->getName());
	}

	/**
	 * Initialize the static settings manager for this plugin instance.
	 *
	 * @return void
	 */
	protected function initStaticSettingsManager(): void
	{
		$this->staticSettingsManager = new StaticSettingsManager($this->id);
	}

	/**
	 * initializes adapter hooks
	 *
	 * @return void
	 */
	protected function initAdapterHooks(): void
	{
		$this->adapterHooks = new AdapterHooks($this->id, $this->adapter);
		$this->adapterHooks->register();
	}

	/**
	 * Initialize and register the static settings hooks for this plugin instance.
	 *
	 * @return void
	 */
	protected function initStaticSettingsHooks(): void
	{
		$this->staticSettingsHooks = new StaticSettingsHooks($this->id, $this->staticSettingsManager);
		$this->staticSettingsHooks->register();
	}

	/**
	 * initializes parcel packer
	 *
	 * @return void
	 */
	protected function initParcelPacker(): void
	{
		$this->parcelPacker = new SimpleParcelPacker(
			$this->logger,
			new SingleItemPacker($this->logger, new Fitter($this->logger))
		);
	}

	/**
	 * initializes builders
	 *
	 * @return void
	 */
	protected function initBuilders(): void
	{
		$this->itemAlterer = new ItemAlterer();
		$this->itemsAlterer = new ItemsAlterer($this->itemAlterer);
		$this->addressBuilder = new AddressBuilder();
		$this->dimensionsBuilder = new DimensionsBuilder($this->dimensionUnit);
		$this->weightBuilder = new WeightBuilder($this->weightUnit);
		$this->itemsBuilder = new ItemsBuilder(
			new ItemBuilder(
				$this->dimensionsBuilder,
				$this->weightBuilder,
				$this->currency
			)
		);
		$this->formSettingsBuilder = new FormSettingsBuilder($this->adapter->getForm());

		$this->shipmentBuilder = new ShipmentBuilder(
			$this->logger,
			$this->addressBuilder,
			new ParcelBuilder(
				$this->dimensionsBuilder,
				$this->weightBuilder,
				$this->itemsBuilder,
				$this->itemsAlterer,
				$this->currency
			),
			$this->formSettingsBuilder
		);
	}

	/**
	 * initializes default settings
	 *
	 * @return void
	 */
	protected function initDefaultSettings(): void
	{
		$countryState = explode(':', get_option('woocommerce_default_country', ''));

		$defaultCountry = '';
		if (count($countryState) > 0) {
			$defaultCountry = $countryState[0];
		}

		$defaultState = '';
		if (count($countryState) > 1) {
			$defaultState = $countryState[1];
		}

		$this->defaultSettings = [
			'licenseKey' => '',
			'debug' => 'no',
			'cache' => 'yes',
			'cacheExpirationInSecs' => 24 * 60 * 60,
			'timeout' => 45,
			'sandbox' => 'yes',
			'displayAdvancedSettings' => 'no',
			'validateProducts' => 'yes',
			'combineBoxes' => 'yes',
			'useCubeDimensions' => 'no',
			'enableLiveShippingRates' => 'yes',
			'validateAddress' => 'no',
			'requireCompanyName' => 'no',
			'cod' => 'no',
			'cod_method' => '', // Will be set properly in syncSettings() after types are initialized
			'insurance' => 'no',
			'signature' => 'no',
			'signature_type' => '',
			'saturday_delivery' => 'no',
			'hold_for_pickup' => 'no',
			'requireCountry' => 'yes',
			'requireCity' => 'no',
			'requirePostalCode' => 'no',
			'requireAddress' => 'no',
			'enableBulkShipmentCreation' => 'no',
			'useServiceSettingsForBulkShipmentCreation' => 'no',
			'requireToBulkCreateShipments' => 'no',
			'requireToBulkPurchasePostage' => 'no',
			'requireToBulkPurchaseNewPostage' => 'no',
			'useSellerAddress' => 'no',
			'useVendorSettings' => 'no',
			'allowMultipleShipments' => 'yes',
			'allowCreateShipmentFeature' => 'yes',
			'allowLinkFeature' => 'yes',
			'allowUnlinkFeature' => 'yes',
			'allowDeleteFeature' => 'yes',
			'allowRefundFeature' => 'yes',
			'allowReturnLabelFeature' => 'yes',
			'allowMediaMailFeature' => 'yes',
			'allowCodFeature' => 'yes',
			'allowInsuranceFeature' => 'yes',
			'allowSignatureFeature' => 'yes',
			'allowSaturdayDeliveryFeature' => 'yes',
			'allowHoldForPickupFeature' => 'yes',
			'allowAlcoholFeature' => 'yes',
			'allowDryIceFeature' => 'yes',
			'allowToExceedShippingTotal' => 'yes',
			'requireToFetchShippingRates' => 'yes',
			'requireToCreateShipment' => 'no',
			'requireToPurchasePostage' => 'no',
			'requireToConfirmShipmentDetails' => 'yes',
			'pdfAutoPrint' => 'no',
			'pdfAutoPrintDialog' => 'yes',
			'importShipmentsEnabled' => 'yes',
			'importShipmentsCronTaskInterval' => HOUR_IN_SECONDS,
			'importShipmentsMaxLimit' => 100,
			'createOrderEnabled' => 'no',
			'createOrderCronTaskInterval' => HOUR_IN_SECONDS,
			'createOrderDelayBetweenAttempts' => DAY_IN_SECONDS,
			'createOrderMaxLimit' => 100,
			'updateShipmentsEnabled' => 'yes',
			'updateShipmentsCronTaskInterval' => HOUR_IN_SECONDS / 2,
			'updateShipmentsFetchInterval' => HOUR_IN_SECONDS,
			'updateShipmentsStatusChangeTimeout' => 10 * DAY_IN_SECONDS,
			'updateShipmentsMaxLimit' => 100,
			'shippingZones' => 'no',
			'displayDeliveryTime' => 'no',
			'displayTrackingType' => 'no',
			'mediaMail' => 'exclude',
			'notifyForStatus' => ['any'],
			'completeOrderForStatuses' => [],
			'fetchRatesPageCondition' => 'any',
			'fetchRatesOnPages' => ['any', 'cart', 'checkout'],
			'defaultTariff' => '6307.90',
			'defaultCountryOfOrigin' => $defaultCountry,
			'defaultShipmentDescription' => __('Order Contents', $this->id),
			'origin' => [
				'company' => get_option('blogname'),
				'email' => get_option('admin_email'),
				'phone' => '18008888888',
				'address' => get_option('woocommerce_store_address', ''),
				'address_2' => get_option('woocommerce_store_address_2', ''),
				'postcode' => get_option('woocommerce_store_postcode', ''),
				'city' => get_option('woocommerce_store_city', ''),
				'state' => $defaultState,
				'country' => $defaultCountry
			],
			'weight_unit' => $this->weightUnit,
			'dimension_unit' => $this->dimensionUnit,
			'minWeight' => round($this->weightConverter->convert(100, $this->weightUnit, 'g'), 2),
			'defaultLength' => round($this->dimensionConverter->convert(100, $this->dimensionUnit, 'mm'), 2),
			'defaultWidth' => round($this->dimensionConverter->convert(100, $this->dimensionUnit, 'mm'), 2),
			'defaultHeight' => round($this->dimensionConverter->convert(50, $this->dimensionUnit, 'mm'), 2),
		];
	}

	/**
	 * loads settings
	 *
	 * @return void
	 */
	protected function loadSettings(): void
	{
		$savedSettings = (array)get_option($this->optionKey, []);
		unset($savedSettings['weight_unit']);
		unset($savedSettings['dimension_unit']);

		$this->settings = array_merge($this->getDefaultSettings(), $savedSettings);

		// Auto-enable Advanced Settings for existing users who have configured advanced features
		if (!empty($savedSettings) && !isset($savedSettings['displayAdvancedSettings'])) {
			$hasAdvancedConfig = false;

			// Check automation features
			if (filter_var($this->settings['createOrderEnabled'] ?? 'no', FILTER_VALIDATE_BOOLEAN)) {
				$hasAdvancedConfig = true;
			}

			// Check for non-default adjustment values
			$adjustmentKeys = [
				'priceAdjustment', 'priceAdjustmentPercent',
				'weightAdjustment', 'weightAdjustmentPercent',
			];
			foreach ($adjustmentKeys as $key) {
				$val = $this->settings[$key] ?? '';
				if ($val !== '' && $val !== '0' && $val !== 0) {
					$hasAdvancedConfig = true;
					break;
				}
			}

			// Check multi-vendor settings
			if (
				filter_var($this->settings['useSellerAddress'] ?? 'no', FILTER_VALIDATE_BOOLEAN)
				|| filter_var($this->settings['useVendorSettings'] ?? 'no', FILTER_VALIDATE_BOOLEAN)
			) {
				$hasAdvancedConfig = true;
			}

			if ($hasAdvancedConfig) {
				$this->settings['displayAdvancedSettings'] = 'yes';
			}
		}

		// Merge static settings (runtime only, never persisted)
		$this->settings = $this->staticSettingsManager->mergeWithStaticSettings($this->settings);

		// plugin settings should never be overwritten by outside forces
		$this->pluginSettings = $this->settings;

		$this->syncSettings();
	}

	/**
	 * syncs settings with other components
	 *
	 * @return void
	 */
	protected function syncSettings(): void
	{
		$this->cache->setUseCache(filter_var($this->settings['cache'] ?? 'no', FILTER_VALIDATE_BOOLEAN));
		$this->cache->setDefaultExpiresAfter(intval($this->settings['cacheExpirationInSecs']));
		$this->logger->setEnabled(filter_var($this->settings['debug'] ?? 'no', FILTER_VALIDATE_BOOLEAN));
		$this->parcelPacker->setSettings($this->settings);

		// we need plugins to load before we can initialize the adapter
		// so WooCommerce logging will be available already
		if (did_action('plugins_loaded')) {
			$this->adapter->init($this->settings)->wait();
		}

		// Set default cod_method after adapter types are initialized
		if (empty($this->settings['cod_method']) && did_action('init') && $this->adapter) {
			$this->settings['cod_method'] = $this->adapter->getTypes()->getCodMethods()->getDefaultKey();
		}

		$this->logger->debug(__FILE__, __LINE__, 'Plugin version: %s', $this->version);
	}
}
