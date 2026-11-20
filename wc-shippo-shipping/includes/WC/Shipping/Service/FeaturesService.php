<?php

/**
 * Reports which carrier features this build supports.
 *
 * Owns the feature-name list and the support probe, so the CLI features command
 * and the list-features ability always advertise the same set. A free build
 * never advertises the label capabilities in HookNames::PRO_ONLY_FEATURES; a
 * pro overlay adds them back through the featureList filter.
 *
 * @package OneTeamSoftware\WC\Shipping\Service
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Service;

use OneTeamSoftware\WC\Shipping\Hooks\HookNames;
use OneTeamSoftware\WC\Shipping\Plugin;

defined('ABSPATH') || exit;

class FeaturesService
{
	/**
	 * Every feature name the plugin knows about.
	 *
	 * Each maps to a {$pluginId}_has{FeatureName}Feature filter that a carrier
	 * answers to advertise support.
	 *
	 * @var string[]
	 */
	private const FEATURE_NAMES = [
		'Sandbox',
		'ShipmentDate',
		'GetRates',
		'CreateShipment',
		'BuyShipment',
		'RefundShipment',
		'CancelShipment',
		'ReturnLabel',
		'CreateOrder',
		'GetOrder',
		'CreateManifest',
		'AddressValidation',
		'UseSellerAddress',
		'Insurance',
		'Signature',
		'Alcohol',
		'DryIce',
		'Cod',
		'SaturdayDelivery',
		'HoldForPickup',
		'Tariff',
		'CustomItems',
		'GetShipments',
		'GetShipment',
		'LinkShipment',
		'DisplayDeliveryTime',
	];

	/**
	 * The carrier plugin being asked what it supports.
	 */
	private Plugin $plugin;

	/**
	 * The carrier plugin ID, used to build the per-feature filter names.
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
	 * Feature names this build advertises, before per-feature probing.
	 *
	 * Starts as every known feature minus the pro-only ones, then passes through
	 * the featureList filter so a pro overlay can add the label features back.
	 *
	 * @return array<int, string>
	 */
	public function getFeatureNames(): array
	{
		$baseFeatureNames = array_values(array_diff(self::FEATURE_NAMES, HookNames::PRO_ONLY_FEATURES));

		$featureNames = apply_filters(
			HookNames::forMethod($this->pluginId, HookNames::FEATURE_LIST),
			$baseFeatureNames
		);

		return is_array($featureNames) ? $featureNames : $baseFeatureNames;
	}

	/**
	 * Feature name => whether this carrier supports it.
	 *
	 * @return array<string, bool>
	 */
	public function collectFeatureSupport(): array
	{
		$features = [];

		foreach ($this->getFeatureNames() as $featureName) {
			$hookName = sprintf('%s_has%sFeature', $this->pluginId, (string) $featureName);
			$features[(string) $featureName] = (bool) apply_filters($hookName, false);
		}

		return $features;
	}
}
