<?php

/**
 * Reads and writes the carrier's settings.
 *
 * Owns the whole write path -- static-config lock check, type inference,
 * structural validation and the cache-safe option write -- so the CLI command
 * and the MCP ability are both thin presenters over one implementation and
 * cannot drift apart. Nothing here touches WP_CLI: warnings are returned as
 * data for the caller to render.
 *
 * @package OneTeamSoftware\WC\Shipping\Service
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Service;

use OneTeamSoftware\WC\Shipping\Hooks\HookNames;
use OneTeamSoftware\WC\Shipping\Plugin;
use Throwable;

defined('ABSPATH') || exit;

class SettingsService
{
	/**
	 * Explicit keys whose values must always be redacted in output.
	 *
	 * @var string[]
	 */
	private const SENSITIVE_KEYS = [
		'liveApiToken',
		'testApiToken',
		'apiToken',
		'licenseKey',
	];

	/**
	 * Case-insensitive pattern matching any key name that holds a secret.
	 *
	 * Matches unambiguous credential terms (token/secret/password/passwd)
	 * anywhere in the key, plus "key" ONLY when it is preceded by a known
	 * secret-key prefix (license/api/private/secret/encryption/access/client/
	 * consumer/signing/auth/webhook), with or without a separating underscore/
	 * hyphen. This redacts genuine credential keys such as liveApiToken,
	 * licenseKey, apiKey, api_key, consumerKey and signingKey, while leaving
	 * incidental "key" substrings (cacheKey, routingKey, keyPrefix, monkey)
	 * untouched so their non-secret values are not corrupted in command output.
	 *
	 * @var string
	 */
	// phpcs:ignore Generic.Files.LineLength.TooLong -- regex constant
	private const SENSITIVE_KEY_PATTERN = '/(token|secret|password|passwd|(?:license|api|private|secret|encryption|access|client|consumer|signing|auth|webhook)[_-]?key)/i';

	/**
	 * Placeholder shown in place of a redacted secret value.
	 *
	 * Fixed length so the original secret length is not leaked.
	 *
	 * @var string
	 */
	private const REDACTED_PLACEHOLDER = '[REDACTED]';

	/**
	 * The carrier plugin whose settings this service reads and writes.
	 */
	private Plugin $plugin;

	/**
	 * The carrier plugin ID, used for option keys and hook names.
	 */
	private string $pluginId;

	/**
	 * Non-fatal notices raised by the last write, e.g. unrecognised service IDs.
	 *
	 * @var string[]
	 */
	private array $warnings = [];

	/**
	 * @param Plugin $plugin The carrier plugin instance.
	 */
	public function __construct(Plugin $plugin)
	{
		$this->plugin = $plugin;
		$this->pluginId = $plugin->getPluginId();
	}

	/**
	 * Non-fatal notices raised by the last operation.
	 *
	 * Returned rather than printed so the CLI can emit WP_CLI::warning() while
	 * the MCP ability puts them in its response.
	 *
	 * @return string[]
	 */
	public function getWarnings(): array
	{
		return $this->warnings;
	}

	/**
	 * Return the redacted flattened settings map.
	 *
	 * Public so the MCP integration can reuse the exact redaction logic
	 * (sensitive-key detection + bracket-notation flattening) without
	 * duplicating it.
	 *
	 * @param string|null $instanceId Optional shipping method instance ID.
	 * @return array<string, string> flat key => redacted value map
	 */
	public function executeListSettings(?string $instanceId = null): array
	{
		$settings = $this->getSettings($instanceId);
		$flattened = $this->flattenSettings($settings);

		$data = [];
		foreach ($flattened as $key => $value) {
			$data[$key] = $this->redactIfNeeded((string) $key, $value);
		}

		return $data;
	}

	/**
	 * Reads one setting by bracket-notation key.
	 *
	 * The raw value and the display value are returned separately so the caller
	 * decides whether a secret is revealed: the CLI reveals only behind --raw
	 * (with a warning), and the MCP abilities never reveal at all.
	 *
	 * @param string $key             bracket-notation key, e.g. origin[city]
	 * @param string|null $instanceId optional shipping-method instance ID
	 * @return array{found: bool, key: string, value?: mixed, displayValue?: string, redactedValue?: string, isSensitive?: bool}
	 */
	public function getSetting(string $key, ?string $instanceId = null): array
	{
		$value = $this->getNestedValue($this->getSettings($instanceId), $key);

		if ($value === null) {
			return ['found' => false, 'key' => $key];
		}

		return [
			'found' => true,
			'key' => $key,
			'value' => $value,
			'displayValue' => $this->stringifyValue($value),
			'redactedValue' => $this->redactIfNeeded($key, $value),
			'isSensitive' => $this->isSensitiveKey($key),
		];
	}

	/**
	 * Validate, coerce, persist a single setting value.
	 *
	 * Public so the MCP integration can reuse the same type-inference,
	 * StaticSettingsManager lock check, structured-validation and cache-bust
	 * write path. WP_CLI::error()/success() stay out of this method so it is
	 * safe to call from non-CLI contexts.
	 *
	 * @param string $key         bracket-notation key (e.g. "origin[city]")
	 * @param string $rawValue    raw user-provided value
	 * @param string|null $instanceId optional per-instance settings key
	 * @param bool $forceString  skip type inference and store the raw string
	 * @return array{
	 *     success?: bool,
	 *     key?: string,
	 *     value?: mixed,
	 *     displayValue?: string,
	 *     error?: string
	 * }
	 */
	public function executeSet(string $key, string $rawValue, ?string $instanceId = null, bool $forceString = false): array
	{
		$this->warnings = [];

		// A secret read back from the listing comes back as the redaction
		// placeholder, and writing that placeholder back would destroy the
		// secret it stands for. A round trip -- read the settings, change one,
		// write them back -- must not be able to do that.
		if ($this->isSensitiveKey($key) && $rawValue === self::REDACTED_PLACEHOLDER) {
			return ['error' => sprintf(
				'Setting "%s" holds a secret and the value given is the redaction placeholder. '
				. 'Supply the real value, not the redacted one.',
				$key
			)
			];
		}

		$staticSettingsManager = $this->plugin->getStaticSettingsManager();
		if ($staticSettingsManager !== null && $staticSettingsManager->hasStaticValueFor($key)) {
			return ['error' => sprintf(
				'Setting "%s" is locked by static configuration (wp-config.php). Cannot modify.',
				$key
			)
			];
		}

		if ($forceString) {
			$value = $rawValue;
		} else {
			$existingValue = $this->getNestedValue($this->getSettings($instanceId), $key);
			$value = $this->inferType($rawValue, $key, $existingValue);
		}

		$validationError = $this->validateSettingValue($key, $value);
		if ($validationError !== '') {
			return ['error' => $validationError];
		}

		$optionKey = $this->getOptionKey($instanceId);
		$settings = (array) get_option($optionKey, []);

		$settings = $this->seedNestedGroup($settings, $key, $instanceId);

		$this->setNestedValue($settings, $key, $value);

		// cache-delete + delete + add pattern handles persistent object cache.
		wp_cache_delete($optionKey, 'options');
		delete_option($optionKey);
		add_option($optionKey, $settings, '', false);

		return [
			'success' => true,
			'key' => $key,
			'value' => $value,
			'displayValue' => $this->stringifyValue($value),
		];
	}

	/**
	 * Validate a setting value before saving.
	 *
	 * Returns an error message string, or empty string if valid.
	 *
	 * @param string $key
	 * @param mixed $value
	 * @return string
	 */
	private function validateSettingValue(string $key, $value): string
	{
		if ($key === 'boxes' && is_array($value)) {
			return $this->validateBoxes($value);
		}

		if ($key === 'services' && is_array($value)) {
			return $this->validateServices($value);
		}

		if ($key === 'origin' && is_array($value)) {
			return $this->validateOrigin($value);
		}

		return '';
	}

	/**
	 * Validate boxes array structure.
	 *
	 * Each box must have: enabled, boxName, type, length, width, height.
	 * Also checks for duplicate box names.
	 *
	 * @param array<int, array<string, mixed>> $boxes
	 * @return string
	 */
	private function validateBoxes(array $boxes): string
	{
		$errors = [];

		foreach ($boxes as $index => $box) {
			$boxErrors = $this->validateBoxEntry($box, $index);
			foreach ($boxErrors as $boxError) {
				$errors[] = $boxError;
			}
		}

		$duplicateErrors = $this->findDuplicateBoxNames($boxes);
		foreach ($duplicateErrors as $duplicateError) {
			$errors[] = $duplicateError;
		}

		if (!empty($errors)) {
			return "Invalid boxes format:\n  " . implode("\n  ", $errors)
				. "\n\nExample: " . json_encode([
					[
						'enabled' => 'yes',
						'boxName' => 'Small Box',
						'type' => 'parcel',
						'length' => '8',
						'width' => '6',
						'height' => '4',
						'weight' => '0.5',
					],
				]);
		}

		return '';
	}

	/**
	 * Find duplicate box names in the boxes array.
	 *
	 * Returns an error message for each duplicate box name found.
	 *
	 * @param array<int, array<string, mixed>> $boxes
	 * @return array<int, string>
	 */
	private function findDuplicateBoxNames(array $boxes): array
	{
		$errors = [];
		$seenNames = [];

		foreach ($boxes as $box) {
			if (!is_array($box) || empty($box['boxName'])) {
				continue;
			}

			$name = (string) $box['boxName'];
			if (in_array($name, $seenNames, true)) {
				$errors[] = sprintf("Duplicate box name: '%s'.", $name);
			} else {
				$seenNames[] = $name;
			}
		}

		return $errors;
	}

	/**
	 * Validate services array structure.
	 *
	 * Each service must have: id, name, enabled.
	 * Also checks for unknown service IDs and warns about them.
	 *
	 * @param array<int, array<string, mixed>> $services
	 * @return string
	 */
	private function validateServices(array $services): string
	{
		$errors = [];

		foreach ($services as $key => $service) {
			$serviceErrors = $this->validateServiceEntry($service, $key);
			foreach ($serviceErrors as $serviceError) {
				$errors[] = $serviceError;
			}
		}

		if (!empty($errors)) {
			$keyedExample = json_encode(['usps_ground_advantage' => ['enabled' => true, 'name' => 'USPS Ground Advantage']]);
			$arrayExample = json_encode([['id' => 'usps_ground_advantage', 'name' => 'USPS Ground Advantage', 'enabled' => true]]);

			return "Invalid services format:\n  " . implode("\n  ", $errors)
				. "\n\nExamples:\n  Keyed (recommended): " . $keyedExample
				. "\n  Array: " . $arrayExample;
		}

		$this->collectUnknownServiceIdWarning($services);

		return '';
	}

	/**
	 * Extract service IDs from the services array.
	 *
	 * Supports both keyed-object format (key is the service ID) and
	 * plain array format (requires explicit id field).
	 *
	 * @param array<int|string, array<string, mixed>> $services
	 * @return array<int, string>
	 */
	private function extractServiceIds(array $services): array
	{
		$serviceIds = [];
		foreach ($services as $key => $service) {
			if (is_array($service) && !empty($service['id'])) {
				$serviceIds[] = (string) $service['id'];
			} elseif (is_string($key) && $key !== '') {
				$serviceIds[] = $key;
			}
		}
		return $serviceIds;
	}

	/**
	 * Validate origin address structure.
	 *
	 * Must have: address, city, country, postcode.
	 *
	 * @param array<string, mixed> $origin
	 * @return string
	 */
	private function validateOrigin(array $origin): string
	{
		$requiredFields = ['address', 'city', 'country', 'postcode'];
		$missing = [];

		foreach ($requiredFields as $field) {
			if (empty($origin[$field])) {
				$missing[] = $field;
			}
		}

		if (!empty($missing)) {
			return sprintf(
				"Origin address is missing required field(s): %s.\n\nExample: %s",
				implode(', ', $missing),
				json_encode([
					'name' => 'Company',
					'address' => '123 Main St',
					'city' => 'San Francisco',
					'state' => 'CA',
					'postcode' => '94105',
					'country' => 'US',
				])
			);
		}

		return '';
	}

	/**
	 * Get known service IDs from the carrier adapter via the WordPress filter.
	 *
	 * Returns an empty array if the adapter is not available or the filter
	 * returns no services, so that callers can skip validation gracefully.
	 *
	 * @return array<int, string>
	 */
	private function getKnownServiceIds(): array
	{
		try {
			$services = apply_filters(
				HookNames::forMethod($this->pluginId, HookNames::GET_SERVICES),
				[]
			);
		} catch (Throwable $throwable) {
			return [];
		}

		if (!is_array($services)) {
			return [];
		}

		return array_map('strval', array_keys($services));
	}

	/**
	 * Get settings array, optionally from a specific instance.
	 *
	 * @param string|null $instanceId
	 * @return array<string, mixed>
	 */
	private function getSettings(?string $instanceId = null): array
	{
		if ($instanceId !== null) {
			// Same key builder the write path uses, so a value set for a zone is
			// the value read back for it.
			return (array) get_option($this->getOptionKey($instanceId), []);
		}

		return $this->plugin->getSettings();
	}

	/**
	 * Get the option key for settings storage.
	 *
	 * Both keys must match what WooCommerce itself uses, or per-zone settings
	 * read and write an option nothing else looks at:
	 * WC_Settings_API::get_option_key() is `woocommerce_{id}_settings` and
	 * WC_Shipping_Method::get_instance_option_key() is
	 * `woocommerce_{id}_{instance_id}_settings`.
	 *
	 * @param string|null $instanceId Shipping method instance id, null for global settings.
	 * @return string
	 */
	private function getOptionKey(?string $instanceId = null): string
	{
		if ($instanceId !== null) {
			return 'woocommerce_' . $this->pluginId . '_' . (int) $instanceId . '_settings';
		}

		return 'woocommerce_' . $this->pluginId . '_settings';
	}

	/**
	 * Flatten a nested settings array using bracket notation.
	 *
	 * @param array<string, mixed> $settings
	 * @param string $prefix
	 * @return array<string, mixed>
	 */
	private function flattenSettings(array $settings, string $prefix = ''): array
	{
		$flattened = [];

		foreach ($settings as $key => $value) {
			$fullKey = $prefix !== '' ? $prefix . '[' . $key . ']' : (string) $key;

			if (is_array($value) && !empty($value) && $this->isAssociativeArray($value)) {
				$flattened = array_merge($flattened, $this->flattenSettings($value, $fullKey));
			} else {
				$flattened[$fullKey] = $value;
			}
		}

		return $flattened;
	}

	/**
	 * Check if an array is associative (has string keys).
	 *
	 * @param array<mixed, mixed> $array
	 * @return bool
	 */
	private function isAssociativeArray(array $array): bool
	{
		if (empty($array)) {
			return false;
		}

		return array_keys($array) !== range(0, count($array) - 1);
	}

	/**
	 * Determine whether a key holds a secret value that must be redacted.
	 *
	 * Matches the explicit denylist (including bracket-notation children) and
	 * any key matching the sensitive-key pattern, so keys containing
	 * token/secret/password/passwd, or "key" with a known secret prefix
	 * (license/api/private/secret/encryption/access), are treated as sensitive
	 * regardless of case. Incidental "key" substrings (e.g. cacheKey,
	 * routingKey) are deliberately NOT matched.
	 *
	 * @param string $key
	 * @return bool
	 */
	private function isSensitiveKey(string $key): bool
	{
		foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
			if ($key === $sensitiveKey || strpos($key, $sensitiveKey . '[') === 0) {
				return true;
			}
		}

		return preg_match(self::SENSITIVE_KEY_PATTERN, $key) === 1;
	}

	/**
	 * Redact a value if its key is sensitive.
	 *
	 * @param string $key
	 * @param mixed $value
	 * @return string
	 */
	private function redactIfNeeded(string $key, $value): string
	{
		if ($this->isSensitiveKey($key)) {
			$stringValue = $this->stringifyValue($value);
			if ($stringValue === '') {
				return '';
			}

			return self::REDACTED_PLACEHOLDER;
		}

		return $this->stringifyValue($value);
	}

	/**
	 * Get a value from a nested array using bracket notation.
	 *
	 * @param array<string, mixed> $settings
	 * @param string $key      key in bracket notation (e.g., origin[country])
	 * @return mixed|null
	 */
	private function getNestedValue(array $settings, string $key)
	{
		preg_match_all('/([^\[\]]+)/', $key, $matches);
		$segments = $matches[1] ?? [];

		if (empty($segments)) {
			return null;
		}

		$current = $settings;
		foreach ($segments as $segment) {
			if (!is_array($current) || !array_key_exists($segment, $current)) {
				return null;
			}
			$current = $current[$segment];
		}

		return $current;
	}

	/**
	 * Starts a nested write from the group as it is currently stored.
	 *
	 * The plugin merges the SAVED settings over the DEFAULTS with
	 * array_merge(), which is shallow: a saved 'origin' replaces the whole
	 * default origin. So writing one member of a group into a store that has
	 * never saved that group would leave a group carrying one member, and
	 * every other member of it -- the postcode, the city -- would be gone.
	 *
	 * Only a key that names a member of a group (origin[country]) is seeded.
	 * Writing the whole group (origin => {...}) replaces it on purpose, and
	 * the service's own validation requires a complete address for it.
	 *
	 * @param array<string, mixed> $settings The settings about to be saved.
	 * @param string $key The bracket-notation key being written.
	 * @param string|null $instanceId Optional shipping method instance ID.
	 * @return array<string, mixed> The settings, with the group seeded.
	 */
	private function seedNestedGroup(array $settings, string $key, ?string $instanceId = null): array
	{
		preg_match_all('/([^\[\]]+)/', $key, $matches);
		$segments = $matches[1] ?? [];

		if (count($segments) < 2) {
			return $settings;
		}

		$group = $segments[0];

		if (isset($settings[$group]) && is_array($settings[$group])) {
			return $settings;
		}

		$stored = $this->getSettings($instanceId);
		if (!isset($stored[$group]) || !is_array($stored[$group])) {
			return $settings;
		}

		$settings[$group] = $stored[$group];

		return $settings;
	}

	/**
	 * Set a value in a nested array using bracket notation.
	 *
	 * @param array<string, mixed> &$settings
	 * @param string $key       key in bracket notation (e.g., origin[country])
	 * @param mixed $value
	 * @return void
	 */
	private function setNestedValue(array &$settings, string $key, $value): void
	{
		preg_match_all('/([^\[\]]+)/', $key, $matches);
		$segments = $matches[1] ?? [];

		if (empty($segments)) {
			return;
		}

		$current = &$settings;
		$lastIndex = count($segments) - 1;

		foreach ($segments as $index => $segment) {
			if ($index === $lastIndex) {
				$current[$segment] = $value;
				break;
			}

			if (!isset($current[$segment]) || !is_array($current[$segment])) {
				$current[$segment] = [];
			}

			$current = &$current[$segment];
		}
	}

	/**
	 * Infer the PHP type from a raw string value.
	 *
	 * yes/no are preserved as boolean-like strings, JSON arrays are decoded,
	 * and numeric strings are coerced to int/float -- EXCEPT for keys that are
	 * known to hold string data (postcode/zip/phone/address/city/state/country)
	 * or whose existing stored value is a string. In those cases the raw string
	 * is preserved so values like the postcode "01730" keep their leading zero.
	 *
	 * @param string $value         Raw value from user input
	 * @param string $key           Setting key (used to detect string-typed settings)
	 * @param mixed $existingValue Currently stored value, if any
	 * @return mixed
	 */
	private function inferType(string $value, string $key = '', $existingValue = null)
	{
		$lower = strtolower($value);

		if ($lower === 'yes') {
			return 'yes';
		}

		if ($lower === 'no') {
			return 'no';
		}

		if ($this->isStringTypedKey($key, $existingValue)) {
			$decoded = json_decode($value, true);
			if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
				return $decoded;
			}

			return $value;
		}

		if (is_numeric($value) && strpos($value, '.') !== false) {
			return (float) $value;
		}

		if (is_numeric($value)) {
			return (int) $value;
		}

		$decoded = json_decode($value, true);
		if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
			return $decoded;
		}

		return $value;
	}

	/**
	 * Determine whether a setting key should keep its raw string value.
	 *
	 * A key is treated as string-typed when its final segment matches a known
	 * string-data pattern (postcode/zip/phone/address/city/state/country) or
	 * when the value currently stored for it is a non-empty string, so numeric
	 * coercion never silently corrupts identifiers such as postcodes.
	 *
	 * @param string $key
	 * @param mixed $existingValue
	 * @return bool
	 */
	private function isStringTypedKey(string $key, $existingValue): bool
	{
		if (preg_match('/postcode|zip|phone|address|city|state|country/i', $key) === 1) {
			return true;
		}

		return is_string($existingValue) && $existingValue !== '';
	}

	/**
	 * Convert a value to a display string.
	 *
	 * @param mixed $value
	 * @return string
	 */
	private function stringifyValue($value): string
	{
		if (is_bool($value)) {
			return $value ? 'yes' : 'no';
		}

		if (is_array($value)) {
			return json_encode($value);
		}

		return (string) $value;
	}

	/**
	 * Validate a single box entry and return a list of error messages.
	 *
	 * Checks that the entry is an array with required fields (boxName, type,
	 * length, width, height) and that dimension values are positive.
	 *
	 * @param mixed $box   Raw box entry from user input
	 * @param int $index Zero-based index in the boxes array
	 * @return array<int, string> List of validation error messages for this entry
	 */
	private function validateBoxEntry($box, int $index): array
	{
		$errors = [];

		if (!is_array($box)) {
			$errors[] = sprintf('Box #%d must be an object, %s given.', $index + 1, gettype($box));
			return $errors;
		}

		$requiredFields = ['boxName', 'type', 'length', 'width', 'height'];
		$missing = [];
		foreach ($requiredFields as $field) {
			if (empty($box[$field])) {
				$missing[] = $field;
			}
		}

		if (!empty($missing)) {
			$boxLabel = !empty($box['boxName']) ? $box['boxName'] : '#' . ($index + 1);
			$errors[] = sprintf('Box "%s" is missing required field(s): %s.', $boxLabel, implode(', ', $missing));
		}

		foreach (['length', 'width', 'height'] as $dimField) {
			if (isset($box[$dimField]) && (float) $box[$dimField] <= 0) {
				$boxLabel = !empty($box['boxName']) ? $box['boxName'] : '#' . ($index + 1);
				$errors[] = sprintf('Box "%s" has invalid %s: must be > 0.', $boxLabel, $dimField);
			}
		}

		return $errors;
	}

	/**
	 * Validate a single service entry and return a list of error messages.
	 *
	 * Handles both keyed-object format (key is the service ID) and plain
	 * array format (requires explicit id and name fields).
	 *
	 * @param mixed $service Raw service entry from user input
	 * @param int|string $key     Array key (string for keyed format, int for array format)
	 * @return array<int, string> List of validation error messages for this entry
	 */
	private function validateServiceEntry($service, $key): array
	{
		$errors = [];

		if (!is_array($service)) {
			$errors[] = sprintf('Service "%s" must be an object, %s given.', $key, gettype($service));
			return $errors;
		}

		// Keyed-object format: {"service_id": {"enabled": true, "name": "..."}}
		// The key IS the service ID, so 'id' field is optional
		$isKeyedFormat = is_string($key) && !empty($key);

		if (!$isKeyedFormat && empty($service['id'])) {
			// phpcs:ignore Generic.Files.LineLength.TooLong -- sprintf message string
			$errors[] = sprintf('Service #%d is missing required field: id (or use keyed format: {"service_id": {"enabled": true}}).', (int) $key + 1);
		}

		// Name is optional in keyed format -- the plugin resolves it from available services
		if (!$isKeyedFormat && empty($service['name'])) {
			$errors[] = sprintf('Service #%d is missing required field: name.', (int) $key + 1);
		}

		return $errors;
	}

	/**
	 * Records a warning when the caller names services the carrier does not know.
	 *
	 * Unknown IDs do not block the save: a carrier may add services faster than
	 * the adapter's catalog is refreshed.
	 *
	 * @param array<int|string, array<string, mixed>> $services
	 * @return void
	 */
	private function collectUnknownServiceIdWarning(array $services): void
	{
		$knownServiceIds = $this->getKnownServiceIds();
		if (empty($knownServiceIds)) {
			return;
		}

		$unknownIds = array_diff($this->extractServiceIds($services), $knownServiceIds);
		if (empty($unknownIds)) {
			return;
		}

		$this->warnings[] = sprintf(
			'Unknown service IDs: %s. Available: %s',
			implode(', ', $unknownIds),
			implode(', ', $knownServiceIds)
		);
	}
}
