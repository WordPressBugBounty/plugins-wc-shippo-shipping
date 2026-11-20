<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\CLI;

use Throwable;
use WP_CLI;

/**
 * Lists carrier services from the adapter's static catalog with enabled status.
 *
 * Shows all available service IDs for the configured carrier along with
 * which services are currently enabled in the plugin settings.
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
 *     # List all services with enabled status
 *     wp wc-shippo-shipping services
 *
 *     # List services as JSON
 *     wp wc-shippo-shipping services --format=json
 */
class ServicesCommand extends AbstractCommand
{
	/**
	 * List all carrier services with enabled status.
	 *
	 * @param array<int, string> $args      positional arguments
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	public function __invoke(array $args, array $assocArgs): void
	{
		$format = $this->resolveFormat($assocArgs, self::SUPPORTED_FORMATS);

		$adapter = $this->plugin->getAdapter();
		if ($adapter === null) {
			WP_CLI::error('Carrier adapter is not available — check API credentials.');
			return;
		}

		try {
			$catalog = $adapter->getTypes()->getServices()->toArray();
		} catch (Throwable $throwable) {
			WP_CLI::error('Failed to retrieve service catalog: ' . $throwable->getMessage());
			return;
		}

		if (empty($catalog)) {
			WP_CLI::warning('No services found in carrier catalog.');
		}

		$enabledServices = $this->plugin->getSettings()['services'] ?? [];
		$rows = $this->buildServiceRows($catalog, $enabledServices);

		$this->outputRecords($rows, ['service_id', 'name', 'enabled'], $format);
	}

	/**
	 * Build service rows from catalog and enabled settings.
	 *
	 * @param array<string, string> $catalog         service_id => service_name pairs
	 * @param array<string, mixed> $enabledServices enabled services from settings
	 * @return array<int, array<string, string>>
	 */
	protected function buildServiceRows(array $catalog, array $enabledServices): array
	{
		$rows = [];
		foreach ($catalog as $serviceId => $serviceName) {
			$rows[] = [
				'service_id' => (string) $serviceId,
				'name' => (string) $serviceName,
				'enabled' => $this->isServiceEnabled($serviceId, $enabledServices) ? 'yes' : 'no',
			];
		}
		return $rows;
	}

	/**
	 * Check if a service is enabled in settings.
	 *
	 * Supports both keyed-object format {"service_id": {"enabled": true}}
	 * and legacy array format [{"id": "service_id", "enabled": true}].
	 *
	 * @param string $serviceId
	 * @param array<string, mixed> $enabledServices
	 * @return bool
	 */
	protected function isServiceEnabled(string $serviceId, array $enabledServices): bool
	{
		// Keyed-object format: {"usps_ground_advantage": {"enabled": true}}
		if (isset($enabledServices[$serviceId]) && is_array($enabledServices[$serviceId])) {
			return !empty($enabledServices[$serviceId]['enabled']);
		}

		// Legacy array format: [{"id": "usps_ground_advantage", "enabled": true}]
		foreach ($enabledServices as $serviceData) {
			if (is_array($serviceData) && ($serviceData['id'] ?? '') === $serviceId) {
				return !empty($serviceData['enabled']);
			}
		}

		return false;
	}
}
