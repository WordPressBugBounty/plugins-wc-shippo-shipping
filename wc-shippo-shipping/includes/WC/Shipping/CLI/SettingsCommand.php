<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\CLI;

use OneTeamSoftware\WC\Shipping\Plugin;
use OneTeamSoftware\WC\Shipping\Service\SettingsService;
use WP_CLI;

/**
 * Manages shipping plugin settings.
 *
 * Provides subcommands to list, get, and set individual settings values.
 * Nested keys use bracket notation (e.g., origin[country]).
 *
 * ## EXAMPLES
 *
 *     # List all settings
 *     wp wc-shippo-shipping settings list
 *
 *     # List settings for a specific instance
 *     wp wc-shippo-shipping settings list --instance=3
 *
 *     # Get a single setting value
 *     wp wc-shippo-shipping settings get origin[country]
 *
 *     # Set a setting value
 *     wp wc-shippo-shipping settings set sandbox yes
 *
 *     # Set a nested value
 *     wp wc-shippo-shipping settings set origin[city] "New York"
 */
class SettingsCommand extends AbstractCommand
{
	/**
	 * Does the actual reading and writing; this command only formats.
	 */
	private SettingsService $settingsService;

	/**
	 * @param Plugin $plugin The carrier plugin instance.
	 */
	public function __construct(Plugin $plugin)
	{
		parent::__construct($plugin);

		$this->settingsService = new SettingsService($plugin);
	}

	/**
	 * List all settings values.
	 *
	 * Flattens nested settings using bracket notation.
	 * Sensitive keys are redacted.
	 *
	 * ## OPTIONS
	 *
	 * [--instance=<id>]
	 * : Show settings for a specific shipping method instance.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     # List all settings
	 *     wp wc-shippo-shipping settings list
	 *
	 *     # List settings as JSON
	 *     wp wc-shippo-shipping settings list --format=json
	 *
	 * @subcommand list
	 * @param array<int, string> $args      positional arguments
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	public function listSettings(array $args, array $assocArgs): void
	{
		$format = $this->resolveFormat($assocArgs);
		$instanceId = isset($assocArgs['instance']) ? (string) $assocArgs['instance'] : null;

		$data = $this->settingsService->executeListSettings($instanceId);

		$this->outputKeyValue($data, $format, ['key', 'value']);
	}

	/**
	 * Get a single setting value by key.
	 *
	 * Outputs value for piping. Sensitive keys are redacted by default.
	 * Use --raw to see the actual value (for debugging).
	 * Nested keys use bracket notation.
	 *
	 * ## OPTIONS
	 *
	 * <key>
	 * : The setting key. Use bracket notation for nested keys (e.g., origin[country]).
	 *
	 * [--instance=<id>]
	 * : Get setting from a specific shipping method instance.
	 *
	 * [--raw]
	 * : Output the raw value without redacting sensitive keys.
	 *
	 * ## EXAMPLES
	 *
	 *     # Get sandbox mode
	 *     wp wc-shippo-shipping settings get sandbox
	 *
	 *     # Get origin country
	 *     wp wc-shippo-shipping settings get origin[country]
	 *
	 *     # Get raw API token value (for debugging)
	 *     wp wc-shippo-shipping settings get liveApiToken --raw
	 *
	 * @param array<int, string> $args      positional arguments
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	public function get(array $args, array $assocArgs): void
	{
		if (empty($args)) {
			WP_CLI::error('Please specify a setting key.');
			return;
		}

		$key = $args[0];
		$instanceId = isset($assocArgs['instance']) ? (string) $assocArgs['instance'] : null;
		$raw = !empty($assocArgs['raw']);

		$result = $this->settingsService->getSetting($key, $instanceId);

		if (empty($result['found'])) {
			WP_CLI::error(sprintf('Setting "%s" not found.', $key));
			return;
		}

		if (!$raw) {
			WP_CLI::log($result['redactedValue']);
			return;
		}

		if (!empty($result['isSensitive'])) {
			WP_CLI::warning('Revealing secret value(s) in plaintext — this will appear in shell history and logs.');
		}

		WP_CLI::log($result['displayValue']);
	}

	/**
	 * Set a setting value.
	 *
	 * Performs type inference on the value. Respects StaticSettingsManager locks
	 * and invalidates cache after write.
	 *
	 * ## OPTIONS
	 *
	 * <key>
	 * : The setting key. Use bracket notation for nested keys (e.g., origin[country]).
	 *
	 * <value>
	 * : The value to set. Type inference rules:
	 *     - yes/no -> kept as the string "yes"/"no"
	 *     - JSON arrays (e.g. '["a","b"]') -> decoded to an array
	 *     - Numeric strings -> int/float, EXCEPT for string-typed keys
	 *       (postcode/zip/phone/address/city/state/country, or keys whose
	 *       current stored value is a string), which keep the raw string so
	 *       leading zeros and similar formatting are preserved.
	 *     - Everything else (including bare true/false or numbers that do not
	 *       decode to a JSON array) is stored as the literal string, so
	 *       `set x true` stores the string "true".
	 *
	 * [--string]
	 * : Force the value to be stored as a raw string, bypassing all type
	 *   inference (useful for numeric-looking identifiers like postcodes).
	 *
	 * [--instance=<id>]
	 * : Set setting for a specific shipping method instance.
	 *
	 * ## EXAMPLES
	 *
	 *     # Enable sandbox mode
	 *     wp wc-shippo-shipping settings set sandbox yes
	 *
	 *     # Set cache expiration
	 *     wp wc-shippo-shipping settings set cacheExpirationInSecs 3600
	 *
	 *     # Set origin city
	 *     wp wc-shippo-shipping settings set origin[city] "New York"
	 *
	 *     # Force a postcode to stay a string (preserves leading zero)
	 *     wp wc-shippo-shipping settings set origin[postcode] 01730 --string
	 *
	 *     # Set an array value via JSON
	 *     wp wc-shippo-shipping settings set notifyForStatus '["any","delivered"]'
	 *
	 * @param array<int, string> $args      positional arguments
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	public function set(array $args, array $assocArgs): void
	{
		if (count($args) < 2) {
			WP_CLI::error('Please specify both a setting key and value.');
			return;
		}

		$key = $args[0];
		$rawValue = $args[1];
		$instanceId = isset($assocArgs['instance']) ? (string) $assocArgs['instance'] : null;
		$forceString = !empty($assocArgs['string']);

		$result = $this->settingsService->executeSet($key, $rawValue, $instanceId, $forceString);

		if (!empty($result['error'])) {
			WP_CLI::error($result['error']);
			return;
		}

		foreach ($this->settingsService->getWarnings() as $warning) {
			WP_CLI::warning($warning);
		}

		WP_CLI::success(sprintf('%s set to %s.', $key, $result['displayValue']));
	}
}
