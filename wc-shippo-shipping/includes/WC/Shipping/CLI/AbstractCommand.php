<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\CLI;

use OneTeamSoftware\WC\Shipping\Plugin;
use WC_Shipping_Zone;
use WC_Shipping_Zones;
use WP_CLI;

use function WP_CLI\Utils\format_items;

abstract class AbstractCommand
{
	/**
	 * Output formats supported by every command.
	 *
	 * These map one-to-one onto the formats WP_CLI\Utils\format_items() renders
	 * natively, so every command emits idiomatic table/csv/json/yaml/count output
	 * from the same record rows.
	 *
	 * @var string[]
	 */
	protected const SUPPORTED_FORMATS = ['table', 'csv', 'json', 'yaml', 'count'];

	/**
	 * Plugin instance
	 */
	protected Plugin $plugin;

	/**
	 * Plugin ID with underscores (for apply_filters hooks)
	 */
	protected string $pluginId;

	/**
	 * Command namespace with hyphens (for user-facing messages)
	 */
	protected string $commandNamespace;

	/**
	 * Constructor
	 *
	 * @param Plugin $plugin
	 */
	public function __construct(Plugin $plugin)
	{
		$this->plugin = $plugin;
		$this->pluginId = $plugin->getPluginId();
		$this->commandNamespace = $plugin->getCommandNamespace();
	}

	/**
	 * Render flat record rows in the requested format via WP-CLI.
	 *
	 * Delegates straight to WP_CLI\Utils\format_items(), so the same rows render
	 * as table/csv/json/yaml/count using the column names as the JSON/CSV keys --
	 * exactly how core `wp` commands behave. No custom JSON shaping is applied.
	 *
	 * @param array<int, array<string, mixed>> $rows    record rows keyed by column name
	 * @param string[] $columns column names (also the JSON/CSV keys)
	 * @param string $format  one of self::SUPPORTED_FORMATS
	 * @return void
	 */
	protected function outputRecords(array $rows, array $columns, string $format): void
	{
		format_items($format, $rows, $columns);
	}

	/**
	 * Render rows as a CLI table, or as JSON with an optional reshape.
	 *
	 * Legacy output helper retained for backward compatibility: PRO and the
	 * per-carrier plugins subclass this base and call it (some with a
	 * $jsonTransform to emit a keyed object for --format=json). New base commands
	 * should prefer outputRecords()/outputKeyValue(), which delegate every format
	 * to WP_CLI\Utils\format_items(). Do not remove without updating all
	 * dependent plugins.
	 *
	 * @param array<int, array<string, mixed>> $rows          data rows (table + JSON)
	 * @param string[] $columns       column names for table display
	 * @param string $format        output format ('json' or 'table')
	 * @param callable|null $jsonTransform optional reshape callback for JSON output
	 * @return void
	 */
	protected function outputAsJsonOrTable(
		array $rows,
		array $columns,
		string $format,
		?callable $jsonTransform = null
	): void {
		if ($format === 'json') {
			$data = $jsonTransform !== null ? $jsonTransform($rows) : $rows;
			WP_CLI::log($this->encodeJson($data));
			return;
		}

		format_items('table', $rows, $columns);
	}

	/**
	 * Resolve and validate the requested output format.
	 *
	 * Defaults to 'table' and rejects any value outside the allowed set so a
	 * typo such as --format=xml fails loudly instead of silently degrading.
	 *
	 * The default allowed set is the SAFE subset ['table', 'json'] because the
	 * legacy outputAsJsonOrTable() renderer only handles those two formats; this
	 * conservative default protects any command that does not explicitly opt in
	 * to the wider set. Commands that render via outputRecords()/outputKeyValue()
	 * support every format and pass self::SUPPORTED_FORMATS explicitly.
	 *
	 * @param array<string, mixed> $assocArgs      associative arguments
	 * @param string[] $allowedFormats formats this command accepts
	 * @return string one of $allowedFormats
	 */
	protected function resolveFormat(array $assocArgs, array $allowedFormats = ['table', 'json']): string
	{
		$format = (string) ($assocArgs['format'] ?? 'table');

		if (!in_array($format, $allowedFormats, true)) {
			WP_CLI::error(sprintf(
				'Invalid --format value "%s". Supported formats: %s.',
				$format,
				implode(', ', $allowedFormats)
			));
		}

		return $format;
	}

	/**
	 * Encode data as JSON, failing loudly on encoding errors.
	 *
	 * Uses JSON_PRETTY_PRINT (matching the output every command already
	 * produces) and aborts via WP_CLI::error on failure so invalid UTF-8 no
	 * longer prints a silent empty line.
	 *
	 * @param mixed $data
	 * @return string
	 */
	protected function encodeJson($data): string
	{
		$encoded = json_encode($data, JSON_PRETTY_PRINT);

		if ($encoded === false) {
			WP_CLI::error(sprintf('Failed to encode output as JSON: %s', json_last_error_msg()));
		}

		return (string) $encoded;
	}

	/**
	 * Render an associative array as field/value record rows in any format.
	 *
	 * Converts the ordered field => value map into a list of two-column rows
	 * keyed by $columns, then renders them via WP_CLI\Utils\format_items(). In
	 * JSON/YAML this yields a list of {field, value} objects (the idiomatic
	 * WP-CLI shape) rather than a single nested object.
	 *
	 * @param array<string, mixed> $data    ordered field => value pairs
	 * @param string $format  one of self::SUPPORTED_FORMATS
	 * @param string[] $columns the two column keys for the field/value pair
	 * @return void
	 */
	protected function outputKeyValue(array $data, string $format, array $columns = ['field', 'value']): void
	{
		[$fieldColumn, $valueColumn] = $columns;

		$rows = [];
		foreach ($data as $key => $value) {
			$rows[] = [
				$fieldColumn => $key,
				$valueColumn => $value,
			];
		}

		format_items($format, $rows, $columns);
	}

	/**
	 * Get the store's configured weight and dimension units.
	 *
	 * @return array{weight: string, dimension: string}
	 */
	protected function getStoreUnits(): array
	{
		return [
			'weight' => get_option('woocommerce_weight_unit', 'lbs'),
			'dimension' => get_option('woocommerce_dimension_unit', 'in'),
		];
	}

	/**
	 * Count this plugin's shipping method instances across all zones.
	 *
	 * Iterates every configured zone plus the "Rest of the World" zone (id 0)
	 * and counts every matching method instance (a zone may hold more than one).
	 *
	 * @return int
	 */
	protected function countPluginInstancesAcrossZones(): int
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
	protected function countPluginInstancesInZone(array $shippingMethods): int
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
