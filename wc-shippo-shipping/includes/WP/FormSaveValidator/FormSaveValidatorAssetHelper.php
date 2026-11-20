<?php

/**
 * This program is free software: you can redistribute it and/or modify it
 * under the terms of the GNU General Public License, version 2, as published by
 * the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 *
 * https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

namespace OneTeamSoftware\WP\FormSaveValidator;

/**
 * Asset helper for the Form Save Validator
 *
 * Handles registration and enqueuing of JS assets.
 * Follows the same pattern as AccordionFormEnhancerAssetHelper.
 */
class FormSaveValidatorAssetHelper
{
	private string $pluginPath;
	private string $pluginId;
	private string $version;

	/**
	 * Constructor
	 *
	 * @param string $pluginPath Path to the main plugin file (for plugins_url resolution)
	 * @param string $pluginId   Plugin identifier for script handles
	 * @param string $version    Plugin version for cache busting
	 */
	public function __construct(string $pluginPath, string $pluginId, string $version = '1.0.0')
	{
		$this->pluginPath = $pluginPath;
		$this->pluginId = $pluginId;
		$this->version = $version;
	}

	/**
	 * Register all form save validator assets (does not enqueue)
	 *
	 * Call this early (e.g., admin_enqueue_scripts) so assets are available
	 * for enqueuing when needed.
	 *
	 * @return void
	 */
	public function register(): void
	{
		$version = $this->getVersion();

		wp_register_script(
			$this->getScriptHandle(),
			$this->getAssetUrl('assets/js/FormSaveValidator', 'js'),
			[],
			$version,
			true
		);

		wp_register_script(
			$this->getLoaderHandle(),
			$this->getAssetUrl('assets/js/FormSaveValidatorLoader', 'js'),
			[$this->getScriptHandle()],
			$version,
			true
		);
	}

	/**
	 * Enqueue all form save validator assets with configuration
	 *
	 * @param array<string, mixed> $config Configuration to pass to the loader via wp_localize_script
	 * @return void
	 */
	public function enqueue(array $config = []): void
	{
		wp_enqueue_script($this->getScriptHandle());
		wp_enqueue_script($this->getLoaderHandle());

		if (!empty($config)) {
			wp_localize_script(
				$this->getLoaderHandle(),
				'formSaveValidatorConfig',
				$config
			);
		}
	}

	/**
	 * Get the main script handle
	 *
	 * @return string
	 */
	public function getScriptHandle(): string
	{
		return $this->pluginId . '-form-save-validator';
	}

	/**
	 * Get the loader script handle
	 *
	 * @return string
	 */
	public function getLoaderHandle(): string
	{
		return $this->pluginId . '-form-save-validator-loader';
	}

	/**
	 * Gets the normalized plugin file path (handles phar: prefix)
	 *
	 * @return string
	 */
	private function getPluginFile(): string
	{
		return $this->pluginPath;
	}

	/**
	 * Gets the version string, using time() in debug mode for cache busting
	 *
	 * @return string
	 */
	private function getVersion(): string
	{
		return defined('WP_DEBUG') && WP_DEBUG ? (string) time() : $this->version;
	}

	/**
	 * Gets the file suffix based on debug mode
	 *
	 * @param string $extension File extension (js, css)
	 * @return string Full extension (.js or .min.js)
	 */
	private function getSuffix(string $extension): string
	{
		$useMinified = !defined('SCRIPT_DEBUG') || !SCRIPT_DEBUG;
		return $useMinified ? '.min.' . $extension : '.' . $extension;
	}

	/**
	 * Gets the URL to a package asset
	 *
	 * @param string $relativePath Path relative to package root
	 * @param string $extension    File extension (js, css)
	 * @return string Full URL to the asset
	 */
	private function getAssetUrl(string $relativePath, string $extension): string
	{
		return plugins_url(
			$relativePath . $this->getSuffix($extension),
			$this->getPluginFile()
		);
	}
}
