<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Configuration;

interface StaticSettingsManagerInterface
{
	public const SOURCE_CONSTANT = 'wp-config.php';
	public const FLAG_DISABLE_SETTINGS = 'DISABLE_SETTINGS';
	public const FLAG_HIDE_SETTINGS = 'HIDE_SETTINGS';

	/**
	 * Merge static configuration values into the provided settings array.
	 *
	 * Static values from wp-config.php constants override stored database values.
	 * Nested arrays are merged recursively so partial static overrides do not
	 * discard editable sibling values.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	public function mergeWithStaticSettings(array $settings): array;

	/**
	 * Determine whether a settings path is controlled by static configuration.
	 *
	 * Examples:
	 * - testApiToken
	 * - licenseKey
	 * - origin[country]
	 *
	 * @param string $path
	 * @return bool
	 */
	public function hasStaticValueFor(string $path): bool;

	/**
	 * Determine whether a static control flag is enabled.
	 *
	 * Supported flags:
	 * - HIDE_SETTINGS
	 * - DISABLE_SETTINGS
	 *
	 * @param string $flag
	 * @return bool
	 */
	public function hasStaticFlag(string $flag): bool;
}
