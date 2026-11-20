<?php

/**
 * Shipping zone abilities: read zones and enable or disable this carrier in them.
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp\Provider
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp\Provider;

use OneTeamSoftware\WC\Shipping\Mcp\AbstractAbilityProvider;
use OneTeamSoftware\WC\Shipping\Service\ZonesService;
use WC_Shipping_Zones;

defined('ABSPATH') || exit;

final class ZonesAbilityProvider extends AbstractAbilityProvider
{
	/**
	 * @return array<int, array<int, mixed>>
	 */
	public function provideAbilityDefinitions(): array
	{
		return [
			[
				'get-shipping-zones',
				__('List shipping zones', 'php-wc-shipping'),
				'List every WooCommerce shipping zone plus "Rest of World" with whether this plugin is active in each.',
				[$this, 'handleListZones'],
				null,
				[
					'zones' => ['type' => 'array', 'description' => 'Every shipping zone with this carrier\'s status in it.'],
				],
			],
			[
				'create-zone-shipping-method',
				__('Add this shipping method to a zone', 'php-wc-shipping'),
				'Enable this carrier in a WooCommerce shipping zone. Returns the new instance ID.',
				[$this, 'handleAddShippingMethod'],
				[
					'type' => 'object',
					'properties' => [
						'zone_id' => ['type' => 'integer', 'minimum' => 0, 'description' => 'Target zone ID (0 = Rest of World).'],
					],
					'required' => ['zone_id'],
				],
				[
					'zone_id' => ['type' => 'integer', 'description' => 'Zone the method was added to.'],
					'zone_name' => ['type' => 'string', 'description' => 'Zone name.'],
					'method_id' => ['type' => 'string', 'description' => 'This carrier\'s shipping method ID.'],
					'instance_id' => ['type' => 'integer', 'description' => 'New shipping method instance ID.'],
				],
			],
			[
				'delete-zone-shipping-method',
				__('Remove this shipping method from a zone', 'php-wc-shipping'),
				'Disable this carrier in a WooCommerce shipping zone by its instance ID.',
				[$this, 'handleRemoveShippingMethod'],
				[
					'type' => 'object',
					'properties' => [
						'zone_id' => ['type' => 'integer', 'minimum' => 0, 'description' => 'Zone ID the instance belongs to.'],
						'instance_id' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Shipping method instance ID to remove.'],
					],
					'required' => ['zone_id', 'instance_id'],
				],
				[
					'zone_id' => ['type' => 'integer', 'description' => 'Zone the instance was removed from.'],
					'zone_name' => ['type' => 'string', 'description' => 'Zone name.'],
					'instance_id' => ['type' => 'integer', 'description' => 'Removed instance ID.'],
					'removed' => ['type' => 'boolean', 'description' => 'True when the instance was removed.'],
				],
			],
		];
	}

	/**
	 * Lists WC shipping zones with whether this plugin is active in each.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleListZones(array $input): array
	{
		return ['zones' => (new ZonesService($this->pluginId))->listZones()];
	}

	/**
	 * Add this plugin's shipping method to a WooCommerce shipping zone.
	 *
	 * Always adds THIS carrier ($this->pluginId) so the ability cannot be used
	 * to add unrelated shipping methods. Zone 0 is "Rest of World".
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleAddShippingMethod(array $input): array
	{
		if (!isset($input['zone_id'])) {
			return ['error' => 'zone_id is required.'];
		}

		$zoneId = (int) $input['zone_id'];
		$zone = WC_Shipping_Zones::get_zone($zoneId);
		if (!$zone) {
			return ['error' => sprintf('Shipping zone %d was not found.', $zoneId)];
		}

		$instanceId = $zone->add_shipping_method($this->pluginId);

		return [
			'zone_id' => $zoneId,
			'zone_name' => $zone->get_zone_name(),
			'method_id' => $this->pluginId,
			'instance_id' => (int) $instanceId,
		];
	}

	/**
	 * Remove a shipping method instance from a WooCommerce shipping zone.
	 *
	 * Only removes instances belonging to THIS carrier, so the ability cannot
	 * delete other plugins' shipping methods.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleRemoveShippingMethod(array $input): array
	{
		if (!isset($input['zone_id'])) {
			return ['error' => 'zone_id is required.'];
		}

		if (!isset($input['instance_id'])) {
			return ['error' => 'instance_id is required.'];
		}

		$zoneId = (int) $input['zone_id'];
		$instanceId = (int) $input['instance_id'];

		$zone = WC_Shipping_Zones::get_zone($zoneId);
		if (!$zone) {
			return ['error' => sprintf('Shipping zone %d was not found.', $zoneId)];
		}

		$method = WC_Shipping_Zones::get_shipping_method($instanceId);
		if (!$method || $method->id !== $this->pluginId) {
			return ['error' => sprintf('Instance %d does not belong to this shipping method.', $instanceId)];
		}

		$zone->delete_shipping_method($instanceId);

		return [
			'zone_id' => $zoneId,
			'zone_name' => $zone->get_zone_name(),
			'instance_id' => $instanceId,
			'removed' => true,
		];
	}

	/**
	 * Which zones this shipping method serves, and its placement in them.
	 *
	 * @return string
	 */
	protected function abilityDomain(): string
	{
		return 'shipping-zones';
	}
}
