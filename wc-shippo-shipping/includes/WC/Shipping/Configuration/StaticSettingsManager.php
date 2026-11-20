<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Configuration;

final class StaticSettingsManager implements StaticSettingsManagerInterface
{
	private string $prefix;

	/** @var array<string, mixed>|null */
	private ?array $staticSettingsCache = null;

	/** @var array<string, array{value: mixed, source: string|null}> */
	private array $perKeyCache = [];

	/**
	 * Build a manager for one plugin's wp-config constant namespace.
	 *
	 * @param string $pluginId
	 * @return void
	 */
	public function __construct(string $pluginId)
	{
		$normalized = strtoupper(str_replace('-', '_', $pluginId));
		$this->prefix = 'ONETEAMSOFTWARE_' . $normalized . '_';
	}

	/**
	 * Merge static configuration into runtime settings for the current plugin.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	public function mergeWithStaticSettings(array $settings): array
	{
		$result = $this->mergeSettingsRecursively($settings, $this->getStaticSettings());

		$licenseKey = $this->getStaticLicenseKey();
		if ($licenseKey !== null) {
			$result['licenseKey'] = $licenseKey;
		}

		return $result;
	}

	/**
	 * Check whether a settings path is locked by static configuration.
	 *
	 * @param string $path
	 * @return bool
	 */
	public function hasStaticValueFor(string $path): bool
	{
		if ($this->normalizeSettingPath($path) === ['licenseKey']) {
			return $this->getStaticLicenseKey() !== null
				|| $this->hasSettingPath($this->getStaticSettings(), ['licenseKey']);
		}

		return $this->hasSettingPath($this->getStaticSettings(), $this->normalizeSettingPath($path));
	}

	/**
	 * Check whether a global static control flag is enabled.
	 *
	 * @param string $flag
	 * @return bool
	 */
	public function hasStaticFlag(string $flag): bool
	{
		$normalizedFlag = strtoupper($flag);
		if ($normalizedFlag === StaticSettingsManagerInterface::FLAG_DISABLE_SETTINGS) {
			return $this->isTruthy($this->getValue(StaticSettingsManagerInterface::FLAG_HIDE_SETTINGS))
				|| $this->isTruthy($this->getValue(StaticSettingsManagerInterface::FLAG_DISABLE_SETTINGS));
		}

		if ($normalizedFlag === StaticSettingsManagerInterface::FLAG_HIDE_SETTINGS) {
			return $this->isTruthy($this->getValue(StaticSettingsManagerInterface::FLAG_HIDE_SETTINGS));
		}

		return false;
	}

	/**
	 * Read and cache the static SETTINGS payload for the current plugin.
	 *
	 * @return array<string, mixed>
	 */
	private function getStaticSettings(): array
	{
		if ($this->staticSettingsCache !== null) {
			return $this->staticSettingsCache;
		}

		$value = $this->getValue('SETTINGS');
		if ($value === null) {
			$this->staticSettingsCache = [];
			return $this->staticSettingsCache;
		}

		if (is_array($value)) {
			$this->staticSettingsCache = $value;
			return $this->staticSettingsCache;
		}

		$this->staticSettingsCache = [];
		return $this->staticSettingsCache;
	}

	/**
	 * Read a raw static value from wp-config.php and remember its source.
	 *
	 * @param string $key
	 * @return array{value: mixed, source: string|null}
	 */
	private function getValueWithSource(string $key): array
	{
		$upperKey = strtoupper($key);
		if (isset($this->perKeyCache[$upperKey])) {
			return $this->perKeyCache[$upperKey];
		}

		$constantName = $this->prefix . $upperKey;

		if (defined($constantName)) {
			$result = [
				'value' => $this->parseValue(constant($constantName)),
				'source' => StaticSettingsManagerInterface::SOURCE_CONSTANT,
			];
			$this->perKeyCache[$upperKey] = $result;
			return $result;
		}

		$result = ['value' => null, 'source' => null];
		$this->perKeyCache[$upperKey] = $result;
		return $result;
	}

	/**
	 * Read a static value without its source metadata.
	 *
	 * @param string $key
	 * @return mixed
	 */
	private function getValue(string $key)
	{
		return $this->getValueWithSource($key)['value'];
	}

	/**
	 * Read the static license key if one is defined for the plugin.
	 *
	 * @return string|null
	 */
	private function getStaticLicenseKey(): ?string
	{
		$value = $this->getValue('LICENSE_KEY');

		return is_string($value) ? $value : null;
	}

	/**
	 * Check whether a nested path exists inside the static settings tree.
	 *
	 * @param array<string, mixed> $settings
	 * @param string[] $path
	 * @return bool
	 */
	private function hasSettingPath(array $settings, array $path): bool
	{
		if ($path === []) {
			return false;
		}

		$current = $settings;
		$lastIndex = count($path) - 1;

		foreach ($path as $index => $segment) {
			if (!is_array($current) || !array_key_exists($segment, $current)) {
				return false;
			}

			if ($index === $lastIndex) {
				return true;
			}

			$current = $current[$segment];
		}

		return false;
	}

	/**
	 * Normalize a form field path into path segments for nested lookup.
	 *
	 * @param string $path
	 * @return string[]
	 */
	private function normalizeSettingPath(string $path): array
	{
		if ($path === '') {
			return [];
		}

		preg_match_all('/([^\[\]]+)/', $path, $matches);
		$segments = $matches[1] ?? [];

		return array_values(array_filter($segments, static function ($segment): bool {
			return $segment !== '';
		}));
	}

	/**
	 * Recursively overlay static settings on top of runtime settings.
	 *
	 * @param array<string, mixed> $settings
	 * @param array<string, mixed> $staticSettings
	 * @return array<string, mixed>
	 */
	private function mergeSettingsRecursively(array $settings, array $staticSettings): array
	{
		$result = $settings;

		foreach ($staticSettings as $key => $staticValue) {
			if (
				isset($result[$key]) &&
				is_array($result[$key]) &&
				is_array($staticValue)
			) {
				$result[$key] = $this->mergeSettingsRecursively($result[$key], $staticValue);
				continue;
			}

			$result[$key] = $staticValue;
		}

		return $result;
	}

	/**
	 * Decode JSON-like scalar or structured values from static configuration.
	 *
	 * @param mixed $value
	 * @return mixed
	 */
	private function parseValue($value)
	{
		if (!is_string($value)) {
			return $value;
		}

		$decoded = json_decode($value, true);
		if (json_last_error() === JSON_ERROR_NONE) {
			return $decoded;
		}

		return $value;
	}

	/**
	 * Normalize supported truthy static flag values to a boolean result.
	 *
	 * @param mixed $value
	 * @return bool
	 */
	private function isTruthy($value): bool
	{
		return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
	}
}
