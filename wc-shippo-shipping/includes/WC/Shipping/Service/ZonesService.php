<?php

/**
 * Reads WooCommerce shipping zones and this carrier's presence in them.
 *
 * The zone list is assembled the same way for the CLI zones command and the
 * list-zones ability: every configured zone plus "Rest of World", each row
 * carrying the zone's locations and this plugin's instance if it is enabled
 * there. Owning it here keeps the two from disagreeing about what "active in
 * a zone" means. Returns data only; the CLI adds its own warnings.
 *
 * @package OneTeamSoftware\WC\Shipping\Service
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Service;

use WC_Shipping_Zone;
use WC_Shipping_Zones;

defined('ABSPATH') || exit;

class ZonesService
{
	/**
	 * Shipping method id of the carrier whose coverage is being reported.
	 */
	private string $pluginId;

	/**
	 * @param string $pluginId The carrier's shipping method id.
	 */
	public function __construct(string $pluginId)
	{
		$this->pluginId = $pluginId;
	}

	/**
	 * Every shipping zone, plus "Rest of World" last.
	 *
	 * @return array<int, array<string, mixed>> One row per zone; see buildZoneRow() for the shape.
	 */
	public function listZones(): array
	{
		$zones = [];

		foreach (WC_Shipping_Zones::get_zones() as $zoneData) {
			$zones[] = $this->buildZoneRow(
				(int) $zoneData['zone_id'],
				(string) ($zoneData['zone_name'] ?? ''),
				$zoneData['shipping_methods'] ?? []
			);
		}

		$restOfWorld = new WC_Shipping_Zone(0);
		$zones[] = $this->buildZoneRow(
			0,
			$restOfWorld->get_zone_name() ?: 'Rest of World',
			$restOfWorld->get_shipping_methods()
		);

		return $zones;
	}

	/**
	 * One zone summary row including whether this carrier is enabled in it.
	 *
	 * @param int $zoneId Zone id, 0 for "Rest of World".
	 * @param string $zoneName Zone name as WooCommerce reports it.
	 * @param array<int, object> $shippingMethods Method instances configured in the zone.
	 * @return array{zone_id: int, zone_name: string, locations: array<int, string>, plugin_active: bool,
	 *     instance_id: int|null, method_id: string|null}
	 */
	private function buildZoneRow(int $zoneId, string $zoneName, array $shippingMethods): array
	{
		$pluginInstance = $this->findPluginInstance($shippingMethods);

		return [
			'zone_id' => $zoneId,
			'zone_name' => $zoneName,
			'locations' => $this->getZoneLocationLabels($zoneId),
			'plugin_active' => $pluginInstance !== null,
			'instance_id' => $pluginInstance ? (int) $pluginInstance->instance_id : null,
			'method_id' => $pluginInstance ? $this->pluginId : null,
		];
	}

	/**
	 * This carrier's method instance within a zone's methods, if enabled.
	 *
	 * @param array<int, object> $shippingMethods Method instances configured in the zone.
	 * @return object|null
	 */
	private function findPluginInstance(array $shippingMethods): ?object
	{
		foreach ($shippingMethods as $shippingMethod) {
			if (isset($shippingMethod->id) && $shippingMethod->id === $this->pluginId) {
				return $shippingMethod;
			}
		}

		return null;
	}

	/**
	 * Human-readable location labels for a zone.
	 *
	 * @param int $zoneId Zone id, 0 for "Rest of World".
	 * @return array<int, string>
	 */
	private function getZoneLocationLabels(int $zoneId): array
	{
		if ($zoneId === 0) {
			return ['Everywhere else'];
		}

		$zoneLocations = (new WC_Shipping_Zone($zoneId))->get_zone_locations();
		if (empty($zoneLocations)) {
			return ['Everywhere'];
		}

		return array_column($zoneLocations, 'code');
	}
}
