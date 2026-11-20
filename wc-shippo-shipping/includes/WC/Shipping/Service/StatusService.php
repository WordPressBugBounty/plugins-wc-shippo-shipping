<?php

/**
 * Collects the plugin's diagnostic status.
 *
 * Version, carrier, sandbox/debug flags, origin, how many zones the method is
 * active in, and which multi-vendor platform is present. Shared by the CLI
 * status command and the get-status MCP ability so both report identically.
 *
 * @package OneTeamSoftware\WC\Shipping\Service
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Service;

use OneTeamSoftware\WC\Shipping\Plugin;
use Throwable;
use WC_Shipping_Zone;
use WC_Shipping_Zones;

defined('ABSPATH') || exit;

class StatusService
{
	/**
	 * Multi-vendor platforms and the "dir/plugin-file.php" candidates that
	 * identify each one.
	 *
	 * Every entry is a real plugin file so detection works through both
	 * is_plugin_active() and the active_plugins option fallback. Multiple
	 * candidate files per platform cover the lite/pro/legacy package layouts.
	 *
	 * @var array<string, string[]>
	 */
	private const MULTIVENDOR_PLATFORMS = [
		'Dokan' => ['dokan-lite/dokan.php', 'dokan/dokan.php', 'dokan-pro/dokan-pro.php'],
		'MultiVendorX' => ['dc-woocommerce-multi-vendor/dc_product_vendor.php'],
		'WCFM' => ['wc-frontend-manager/wc_frontend_manager.php', 'wc-multivendor-marketplace/wc-multivendor-marketplace.php'],
		'WC Product Vendors' => ['woocommerce-product-vendors/woocommerce-product-vendors.php', 'wc-product-vendors/wc-product-vendors.php'],
		'WC Vendors' => ['wc-vendors/class-wc-vendors.php'],
		'YITH Multi Vendor' => [
			'yith-woocommerce-multi-vendor/init.php',
			'yith-woocommerce-product-vendors/init.php',
			'yith-woocommerce-product-vendors-premium/init.php',
		],
	];

	/**
	 * The carrier plugin being reported on.
	 */
	private Plugin $plugin;

	/**
	 * The carrier plugin ID, used to recognise this method inside zones.
	 */
	private string $pluginId;

	/**
	 * @param Plugin $plugin The carrier plugin instance.
	 */
	public function __construct(Plugin $plugin)
	{
		$this->plugin = $plugin;
		$this->pluginId = $plugin->getPluginId();
	}

	/**
	 * Collect all status data points.
	 *
	 * Public so the MCP integration can reuse the same data shape without
	 * re-implementing the multi-vendor detection / instance counting.
	 *
	 * @param array<string, mixed> $settings current plugin settings
	 * @return array<string, string>
	 */
	public function collectStatusData(array $settings): array
	{
		$adapter = $this->plugin->getAdapter();

		$carrierName = '';
		if ($adapter !== null) {
			try {
				$carrierName = $adapter->getName();
			} catch (Throwable $throwable) {
				$carrierName = sprintf('(error: %s)', $throwable->getMessage());
			}
		}

		$sandboxMode = filter_var($settings['sandbox'] ?? 'no', FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
		$debugMode = filter_var($settings['debug'] ?? 'no', FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
		$cacheEnabled = filter_var($settings['cache'] ?? 'no', FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
		$liveRates = filter_var($settings['enableLiveShippingRates'] ?? 'no', FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';

		$originCountry = $settings['origin']['country'] ?? '';
		$originCity = $settings['origin']['city'] ?? '';

		$instanceCount = $this->countPluginInstancesAcrossZones();
		$multiVendor = $this->detectMultiVendorPlatform();

		return [
			'Plugin Version' => $this->plugin->getVersion(),
			'Carrier' => $carrierName,
			'Sandbox Mode' => $sandboxMode,
			'Debug Mode' => $debugMode,
			'Cache' => $cacheEnabled,
			'Live Rates' => $liveRates,
			'Origin Country' => $originCountry,
			'Origin City' => $originCity,
			'Shipping Method Instances' => (string) $instanceCount,
			'Multi-Vendor Platform' => $multiVendor,
		];
	}

	/**
	 * Detect which multi-vendor platforms are active.
	 *
	 * Iterates self::MULTIVENDOR_PLATFORMS and reports every platform with at
	 * least one active candidate plugin file.
	 *
	 * @return string comma-separated platform names, or 'None'
	 */
	private function detectMultiVendorPlatform(): string
	{
		if (!function_exists('is_plugin_active')) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$detected = [];
		foreach (self::MULTIVENDOR_PLATFORMS as $name => $pluginFiles) {
			foreach ($pluginFiles as $pluginFile) {
				if ($this->isPluginActiveBySlug($pluginFile)) {
					$detected[] = $name;
					break;
				}
			}
		}

		if (empty($detected)) {
			return 'None';
		}

		return implode(', ', $detected);
	}

	/**
	 * Check whether a "dir/plugin-file.php" is active.
	 *
	 * Prefers WordPress' is_plugin_active() when available and also reads the
	 * active_plugins option directly so detection still works in contexts where
	 * is_plugin_active() is unavailable or not yet primed.
	 *
	 * @param string $pluginFile plugin file relative to the plugins directory
	 * @return bool
	 */
	private function isPluginActiveBySlug(string $pluginFile): bool
	{
		if (function_exists('is_plugin_active') && is_plugin_active($pluginFile)) {
			return true;
		}

		$activePlugins = (array) get_option('active_plugins', []);

		return in_array($pluginFile, $activePlugins, true);
	}

	/**
	 * Count this plugin's shipping method instances across all zones.
	 *
	 * Iterates every configured zone plus the "Rest of the World" zone (id 0)
	 * and counts every matching method instance (a zone may hold more than one).
	 *
	 * @return int
	 */
	private function countPluginInstancesAcrossZones(): int
	{
		$count = 0;

		foreach (WC_Shipping_Zones::get_zones() as $zoneData) {
			$count += $this->countPluginInstancesInZone($zoneData['shipping_methods'] ?? []);
		}

		$restOfWorld = new WC_Shipping_Zone(0);
		$count += $this->countPluginInstancesInZone($restOfWorld->get_shipping_methods());

		return $count;
	}

	/**
	 * Count this plugin's shipping method instances within a single zone.
	 *
	 * @param array<int, object> $shippingMethods methods from WC zone data
	 * @return int
	 */
	private function countPluginInstancesInZone(array $shippingMethods): int
	{
		$count = 0;

		foreach ($shippingMethods as $shippingMethod) {
			if (isset($shippingMethod->id) && $shippingMethod->id === $this->pluginId) {
				$count++;
			}
		}

		return $count;
	}
}
