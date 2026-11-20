<?php

/**
 * Settings abilities: read the carrier configuration and write it back.
 *
 * set-settings accepts any carrier setting, in the same vocabulary
 * get-plugin-settings lists them in -- bracket notation for a nested setting
 * (origin[country]) -- and validates the input against the shipping method's
 * declared form fields when the handler runs. The form fields cannot be read
 * at registration time: wp_abilities_api_init fires lazily, and a
 * plugins_loaded-phase caller that triggers it makes WC_Shipping cache its
 * method list before any carrier has registered (#434), which hides the
 * carrier from every later consumer of that cache.
 *
 * @package OneTeamSoftware\WC\Shipping\Mcp\Provider
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Mcp\Provider;

use OneTeamSoftware\WC\Shipping\Mcp\AbstractAbilityProvider;
use OneTeamSoftware\WC\Shipping\Service\SettingsService;

use function WC;

defined('ABSPATH') || exit;

final class SettingsAbilityProvider extends AbstractAbilityProvider
{
	/**
	 * What instance_id means, and the prerequisite that is easy to miss.
	 *
	 * A per-zone value is only ever consulted for setting groups selected in the
	 * global shippingZoneFields multiselect. Without that, a zone write succeeds
	 * and is then ignored at checkout, which looks identical to a bug. Stating it
	 * on the parameter is the only place a caller reading the schema will see it.
	 *
	 * @var string
	 */
	// phpcs:ignore Generic.Files.LineLength.TooLong -- single user-facing sentence
	private const INSTANCE_ID_DESCRIPTION = 'Shipping method instance ID, from get-shipping-zones, to read or '
		. 'write settings for one shipping zone instead of globally. Per-zone values only take effect for the '
		. 'setting groups selected in the global shippingZoneFields setting; omit for global settings.';

	/**
	 * What a bracket-notation group is, and why it stays open.
	 *
	 * Members are declared from the fields the carrier exposes right now, but the
	 * group deliberately does not close to them. A few fields only appear once
	 * another setting turns them on — the return address form is empty until
	 * return_address[enabled] is yes — so closing the group would reject the very
	 * call that enables it, and the schema a client cached would be wrong the
	 * moment the setting changed.
	 *
	 * @var string
	 */
	// phpcs:ignore Generic.Files.LineLength.TooLong -- single user-facing sentence
	private const GROUPED_SETTING_DESCRIPTION = 'Grouped setting; pass its members as an object. Members listed here are the ones this carrier exposes now; further members become available once the setting that gates them is enabled, and may be sent in the same call.';

	/**
	 * @return array<int, array<int, mixed>>
	 */
	public function provideAbilityDefinitions(): array
	{
		return [
			[
				'get-plugin-settings',
				__('List shipping settings', 'php-wc-shipping'),
				'Flatten the entire settings array using bracket notation with sensitive keys (tokens/license keys) redacted.',
				[$this, 'handleListSettings'],
				[
					'type' => 'object',
					'properties' => [
						'instance_id' => ['type' => 'string', 'description' => self::INSTANCE_ID_DESCRIPTION],
					],
				],
				[
					'settings' => ['type' => 'object', 'description' => 'Flattened settings, secrets redacted.'],
				],
			],
			[
				'update-plugin-settings',
				__('Set shipping settings', 'php-wc-shipping'),
				// @codingStandardsIgnoreLine
				'Configure the carrier. Keys use the vocabulary get-plugin-settings returns -- bracket notation for a nested setting, e.g. origin[country] -- and are validated against the carrier\'s declared settings when the tool runs.',
				[$this, 'handleSetSettings'],
				[
					'type' => 'object',
					'properties' => [
						'instance_id' => ['type' => 'string', 'description' => self::INSTANCE_ID_DESCRIPTION],
					],
					// The accepted keys are the shipping method's form fields, which
					// are only readable once the carrier has booted (init@10). Reading
					// them here, at wp_abilities_api_init, is what poisons
					// WC_Shipping::$shipping_methods for a plugins_loaded-phase
					// registry touch (#434), so the schema stays generic and the
					// handler validates against the real fields.
					'additionalProperties' => true,
					'minProperties' => 1,
				],
				[
					'applied' => ['type' => 'object', 'description' => 'Settings written, key => stored value.'],
					'applied_count' => ['type' => 'integer', 'description' => 'How many settings were written.'],
					'errors' => ['type' => 'object', 'description' => 'Per-key failures; absent when all writes succeeded.'],
				],
			],
		];
	}

	/**
	 * Returns the redacted flattened settings map.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleListSettings(array $input): array
	{
		$instanceId = isset($input['instance_id']) ? (string) $input['instance_id'] : null;

		$service = new SettingsService($this->plugin);

		return ['settings' => $service->executeListSettings($instanceId)];
	}

	/**
	 * Applies the supplied settings.
	 *
	 * The tool's registered input schema is generic (see provideAbilityDefinitions),
	 * so unknown keys and invalid values are rejected HERE, against the shipping
	 * method's declared form fields -- readable now because the handler runs long
	 * after the carrier has booted. What remains after validation are runtime
	 * failures the schema cannot express -- a wp-config.php static lock, for
	 * instance. Those are collected per key rather than aborting, so one locked
	 * setting does not discard the rest of the batch.
	 *
	 * The keys accepted are the keys get-plugin-settings hands out -- bracket
	 * notation for a nested setting (origin[country]) -- so a value read back
	 * can be written back without translating the vocabulary first.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function handleSetSettings(array $input): array
	{
		$applied = [];
		$errors = [];

		// instance_id targets a shipping zone; it is not itself a setting, so it
		// must come out of the loop or it would be written as one.
		$instanceId = isset($input['instance_id']) ? (string) $input['instance_id'] : null;
		unset($input['instance_id']);

		if ($input === []) {
			return ['error' => 'At least one setting is required.'];
		}

		$schemaError = $this->findSettingsInputError($input, $instanceId);
		if ($schemaError !== '') {
			return ['error' => $schemaError];
		}

		foreach ($input as $rawKey => $rawValue) {
			$result = $this->handleSetSetting([
				'key' => (string) $rawKey,
				'value' => is_array($rawValue) ? (string) wp_json_encode($rawValue) : (string) $rawValue,
				'instance_id' => $instanceId,
			]);

			if (isset($result['error'])) {
				$errors[(string) $rawKey] = $result['error'];
				continue;
			}

			$applied[(string) $rawKey] = $result['value'];
		}

		$response = ['applied' => $applied, 'applied_count' => count($applied)];
		if ($errors !== []) {
			$response['errors'] = $errors;
		}

		return $response;
	}

	/**
	 * How the plugin is set up, and whether that setup works -- reading a
	 * configuration's health is reading the configuration. Prefixed because
	 * `settings` is WordPress core's row, and shipping's configuration must not
	 * be reachable through a grant meant for the site's.
	 *
	 * @return string
	 */
	protected function abilityDomain(): string
	{
		return 'settings';
	}

	/**
	 * Writes a single setting value through the settings service.
	 *
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	private function handleSetSetting(array $input): array
	{
		$key = isset($input['key']) ? sanitize_text_field((string) $input['key']) : '';
		$rawValue = isset($input['value']) ? (string) $input['value'] : '';
		$instanceId = isset($input['instance_id']) ? (string) $input['instance_id'] : null;
		$forceString = !empty($input['force_string']);

		if ($key === '') {
			return ['error' => 'key is required.'];
		}

		$service = new SettingsService($this->plugin);
		$result = $service->executeSet($key, $rawValue, $instanceId, $forceString);

		if (isset($result['error'])) {
			return $result;
		}

		return ['success' => true, 'key' => $result['key'], 'value' => $result['value']];
	}

	/**
	 * Every setting key this carrier accepts, with the shape its value must have.
	 *
	 * The vocabulary is the one get-plugin-settings hands out: bracket notation
	 * for a nested setting (origin[country]), the plain name for a flat one.
	 * The two abilities have to agree -- one that lists a key and the other
	 * that refuses it is a round trip that never completes.
	 *
	 * Three sources, in order:
	 *
	 * - the shipping method's form fields: the carrier's own declaration of
	 *   what is configurable and of what shape;
	 * - the parent object form (origin => {country: ...}), kept because it was
	 *   already accepted and it is the only way to write a whole group at once;
	 * - the keys the store actually has stored, so a setting the carrier keeps
	 *   but does not declare as a form field can still be written back.
	 *
	 * A null schema means "accepted, with no declared shape to check the value
	 * against" -- which is the honest answer for a stored key the carrier does
	 * not describe.
	 *
	 * @param string|null $instanceId Optional shipping method instance ID.
	 * @return array<string, array<string, mixed>|null> key => value schema.
	 */
	private function buildSettingsKeySchemas(?string $instanceId = null): array
	{
		$schemas = [];
		$groupMembers = [];

		foreach ($this->getSettingsFormFields() as $key => $field) {
			$type = (string) ($field['type'] ?? 'text');
			if ($type === 'title') {
				continue;
			}

			$name = (string) $key;
			$property = $this->buildSettingPropertySchema($field);

			$parent = strstr($name, '[', true);
			if ($parent === false) {
				$schemas[$name] = $property;
				continue;
			}

			$member = trim(substr($name, strlen($parent)), '[]');

			// The bracket-notation key IS the vocabulary get-plugin-settings
			// returns, so it is accepted on its own.
			$schemas[$name] = $property;

			if (!isset($groupMembers[$parent])) {
				$groupMembers[$parent] = [];
			}

			$groupMembers[$parent][$member] = $property;
		}

		foreach ($groupMembers as $parent => $members) {
			if (isset($schemas[$parent])) {
				// The carrier declares a flat field AND nested members under the
				// same name. The flat field keeps its own shape; the members
				// stay reachable through their bracket-notation keys.
				continue;
			}

			// origin[city] and friends are configured through their parent
			// object, declared with the members the carrier currently exposes
			// so a caller can see the address shape instead of guessing.
			$schemas[$parent] = [
				'type' => 'object',
				'description' => self::GROUPED_SETTING_DESCRIPTION,
				'properties' => $members,
			];
		}

		foreach ($this->getStoredSettingKeys($instanceId) as $storedKey) {
			if (!array_key_exists($storedKey, $schemas)) {
				$schemas[$storedKey] = null;
			}
		}

		return $schemas;
	}

	/**
	 * The setting keys the store currently holds, flattened the way
	 * get-plugin-settings flattens them.
	 *
	 * Read through the same service and the same flattening, so the two
	 * abilities cannot drift: whatever the list hands out is a key the write
	 * path accepts.
	 *
	 * @param string|null $instanceId Optional shipping method instance ID.
	 * @return array<int, string>
	 */
	private function getStoredSettingKeys(?string $instanceId = null): array
	{
		$service = new SettingsService($this->plugin);

		return array_map('strval', array_keys($service->executeListSettings($instanceId)));
	}

	/**
	 * Validates a set-settings payload against the carrier's declared settings.
	 *
	 * The registered tool schema is generic (see provideAbilityDefinitions), so
	 * the checks the platform would have made against a strict schema happen
	 * here, where the real form fields are readable: unknown keys, and values
	 * violating a declared type or enum, must not reach the write loop.
	 *
	 * @param array<string, mixed> $input The payload with instance_id already removed.
	 * @param string|null $instanceId Optional shipping method instance ID.
	 * @return string Error message, or empty string when the payload is valid.
	 */
	private function findSettingsInputError(array $input, ?string $instanceId = null): string
	{
		$schemas = $this->buildSettingsKeySchemas($instanceId);

		foreach ($input as $key => $value) {
			$key = (string) $key;

			if (!array_key_exists($key, $schemas)) {
				return sprintf(
					'Unknown setting key: %s. Accepted keys: %s. Call get-plugin-settings for the accepted keys.',
					$key,
					$this->describeAcceptedKeys($schemas)
				);
			}

			$schema = $schemas[$key];
			if ($schema === null) {
				// A stored setting the carrier does not declare as a form field:
				// accepted, with no declared shape to check the value against.
				continue;
			}

			$error = $this->findValueSchemaError($key, $value, $schema);
			if ($error !== '') {
				return $error;
			}
		}

		return '';
	}

	/**
	 * The keys a caller may write, as one list.
	 *
	 * Named in the error rather than left to a second round trip: an agent
	 * that guessed a key wrong needs to see the vocabulary, not just a refusal.
	 *
	 * @param array<string, array<string, mixed>|null> $schemas The accepted keys.
	 * @return string
	 */
	private function describeAcceptedKeys(array $schemas): string
	{
		$keys = array_map('strval', array_keys($schemas));
		sort($keys);

		if ($keys === []) {
			return '(none)';
		}

		return implode(', ', $keys);
	}

	/**
	 * Checks one value against one declared property.
	 *
	 * @param string $key Setting key, for the error message.
	 * @param mixed $value Supplied value.
	 * @param array<string, mixed> $property Declared property schema.
	 * @return string Error message, or empty string when the value conforms.
	 */
	private function findValueSchemaError(string $key, $value, array $property): string
	{
		$expectedType = $property['type'] ?? 'string';
		$expectedTypes = is_array($expectedType) ? $expectedType : [$expectedType];

		if (in_array('number', $expectedTypes, true)) {
			// The declared number shape also accepts its JSON string form, which
			// is how the WooCommerce options store round-trips numeric settings.
			if (!is_int($value) && !is_float($value) && !is_string($value)) {
				return sprintf('Setting %s must be a number.', $key);
			}

			return '';
		}

		if (in_array('array', $expectedTypes, true) || in_array('object', $expectedTypes, true)) {
			if (!is_array($value)) {
				// @codingStandardsIgnoreLine
				return sprintf('Setting %s must be an object.', $key);
			}

			$error = $this->findGroupMembersError($key, $value, $property);
			if ($error !== '') {
				return $error;
			}

			$items = $property['items'] ?? null;
			$itemsEnum = is_array($items) ? ($items['enum'] ?? null) : null;
			if (is_array($itemsEnum) && $itemsEnum !== []) {
				foreach (array_values($value) as $index => $entry) {
					if (!is_string($entry) || !in_array($entry, $itemsEnum, true)) {
						return sprintf(
							'Setting %s entry %d must be one of: %s.',
							$key,
							(int) $index,
							implode(', ', array_map('strval', $itemsEnum))
						);
					}
				}
			}

			return '';
		}

		if (!is_string($value)) {
			return sprintf('Setting %s must be a string.', $key);
		}

		$enum = $property['enum'] ?? null;
		if (is_array($enum) && $enum !== [] && !in_array($value, $enum, true)) {
			return sprintf(
				'Setting %s must be one of: %s.',
				$key,
				implode(', ', array_map('strval', $enum))
			);
		}

		return '';
	}

	/**
	 * Checks an object value's members against a declared object property
	 * (origin and friends), which rejects undeclared members.
	 *
	 * @param string $key Setting key, for the error message.
	 * @param array<string, mixed> $value Supplied object.
	 * @param array<string, mixed> $property Declared property schema.
	 * @return string Error message, or empty string when every member conforms.
	 */
	private function findGroupMembersError(string $key, array $value, array $property): string
	{
		$members = $property['properties'] ?? null;
		if (!is_array($members)) {
			return '';
		}

		foreach ($value as $memberKey => $memberValue) {
			$member = $members[(string) $memberKey] ?? null;
			if (!is_array($member)) {
				// @codingStandardsIgnoreLine
				return sprintf('Unknown setting key: %s.%s.', $key, $memberKey);
			}

			$error = $this->findValueSchemaError(sprintf('%s.%s', $key, $memberKey), $memberValue, $member);
			if ($error !== '') {
				return $error;
			}
		}

		return '';
	}

	/**
	 * Maps a single WooCommerce form field to its JSON Schema property.
	 *
	 * @param array<string, mixed> $field
	 * @return array<string, mixed>
	 */
	/**
	 * The help text for one setting, as the admin screen states it.
	 *
	 * The field title alone is often too terse to act on ("Shipping Zone
	 * Fields"), while the admin description says what the setting actually does
	 * ("Choose what fields from the plugin settings you would like to overwrite
	 * in shipping zone settings"). Both are carried so a caller reading only the
	 * schema knows as much as someone looking at the settings page. HTML is
	 * stripped and whitespace collapsed - several descriptions are markup.
	 *
	 * @param array<string, mixed> $field One WooCommerce form field definition.
	 * @return string
	 */
	private function buildSettingDescription(array $field): string
	{
		$parts = [];
		foreach (['title', 'description'] as $key) {
			$text = trim(wp_strip_all_tags((string) ($field[$key] ?? '')));
			$text = trim((string) preg_replace('/\s+/', ' ', $text));

			if ($text !== '') {
				$parts[] = $text;
			}
		}

		return implode(' — ', $parts);
	}

	/**
	 * Translates one WooCommerce form field into a JSON Schema property.
	 *
	 * The field's type decides the JSON type, and where the field defines
	 * options they become an enum, so a client sees the valid values and the
	 * platform rejects anything else before the handler runs.
	 *
	 * @param array<string, mixed> $field One WooCommerce form field definition.
	 * @return array<string, mixed>
	 */
	private function buildSettingPropertySchema(array $field): array
	{
		$type = (string) ($field['type'] ?? 'text');
		$options = (!empty($field['options']) && is_array($field['options'])) ? $field['options'] : [];
		$property = ['description' => $this->buildSettingDescription($field)];

		switch ($type) {
			case 'checkbox':
				// WooCommerce stores checkboxes as the strings yes/no.
				$property['type'] = 'string';
				$property['enum'] = ['yes', 'no'];
				break;
			case 'number':
				$property['type'] = ['number', 'string'];
				break;
			case 'multiselect':
				$property['type'] = 'array';
				$property['items'] = $options === []
					? ['type' => 'string']
					: ['type' => 'string', 'enum' => array_map('strval', array_keys($options))];
				break;
			case 'boxes':
				// A plain list of box definitions.
				$property['type'] = 'array';
				break;
			case 'services':
				// Keyed by carrier service id -- {"usps_priority": {"enabled": true,
				// "name": "USPS Priority"}} -- not a list. Declaring it as an array
				// made every attempt to enable a carrier service fail validation
				// before the handler ran, so services could not be configured over
				// MCP at all.
				$property['type'] = 'object';
				break;
			default:
				$property['type'] = 'string';
				if ($options !== []) {
					$property['enum'] = array_map('strval', array_keys($options));
				}
				break;
		}

		if (isset($field['default']) && !is_array($field['default'])) {
			$property['default'] = $field['default'];
		}

		return $property;
	}

	/**
	 * Returns the shipping method's settings form fields (the config schema).
	 *
	 * The form fields live on the WC shipping method instance, which is where the
	 * plugin declares every configurable option, its type and its allowed values.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function getSettingsFormFields(): array
	{
		$shipping = WC()->shipping;
		if ($shipping === null) {
			return [];
		}

		$method = $shipping->get_shipping_methods()[$this->pluginId] ?? null;
		if ($method === null) {
			return [];
		}

		$method->init_form_fields();

		return $method->get_form_fields();
	}
}
