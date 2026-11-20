<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\CLI;

use OneTeamSoftware\WC\Shipping\Service\ZonesService;
use WP_CLI;

/**
 * Lists shipping zones with plugin coverage and actionable guidance.
 *
 * Shows all WooCommerce shipping zones with location details and whether
 * this shipping plugin is active in each zone. Warns when the plugin is
 * not added to any zone, which prevents rates from appearing at checkout.
 *
 * ## OPTIONS
 *
 * [--format=<format>]
 * : Output format.
 * ---
 * default: table
 * options:
 *   - table
 *   - csv
 *   - json
 *   - yaml
 *   - count
 * ---
 *
 * ## EXAMPLES
 *
 *     # List zones with plugin coverage
 *     wp wc-shippo-shipping zones
 *
 *     # List zones as JSON
 *     wp wc-shippo-shipping zones --format=json
 */
class ZonesCommand extends AbstractCommand
{
	/**
	 * List shipping zones with plugin coverage.
	 *
	 * @param array<int, string> $args      positional arguments
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	public function __invoke(array $args, array $assocArgs): void
	{
		$format = $this->resolveFormat($assocArgs, self::SUPPORTED_FORMATS);
		$zones = (new ZonesService($this->pluginId))->listZones();

		$this->emitWarnings($zones);

		$records = [];
		foreach ($zones as $zone) {
			$records[] = [
				'zone_id' => $zone['zone_id'],
				'zone_name' => $zone['zone_name'],
				'zone_locations' => implode(', ', $zone['locations']),
				'plugin_active' => $zone['plugin_active'] ? 'yes' : 'no',
				'instance_id' => $zone['instance_id'] ?? '-',
				'method_id' => $zone['method_id'] ?? '-',
			];
		}

		$this->outputRecords(
			$records,
			['zone_id', 'zone_name', 'zone_locations', 'plugin_active', 'instance_id', 'method_id'],
			$format
		);
	}

	/**
	 * Emit warnings when the plugin has suboptimal zone coverage.
	 *
	 * @param array<int, array{zone_id: int, plugin_active: bool}> $zones
	 * @return void
	 */
	protected function emitWarnings(array $zones): void
	{
		$pluginFoundInAnyZone = false;
		$pluginInNamedZone = false;

		foreach ($zones as $zone) {
			if ($zone['plugin_active']) {
				$pluginFoundInAnyZone = true;
				if ($zone['zone_id'] !== 0) {
					$pluginInNamedZone = true;
				}
			}
		}

		if (!$pluginFoundInAnyZone) {
			WP_CLI::warning(sprintf(
				// phpcs:ignore Generic.Files.LineLength.TooLong -- WP-CLI message string
				'Plugin is NOT added to any shipping zone. No rates will appear at checkout. Add via: wp wc shipping_zone_method create --zone_id=<zone_id> --method_id=%s --user=1',
				$this->pluginId
			));
		} elseif (!$pluginInNamedZone) {
			WP_CLI::warning('Plugin is only in "Rest of World" zone. Domestic rates may not appear for customers in specific zones.');
		}
	}
}
