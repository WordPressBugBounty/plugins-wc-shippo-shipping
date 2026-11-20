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

namespace OneTeamSoftware\WP\AccordionFormEnhancer;

/**
 * Asset helper for the Accordion Form Enhancer
 *
 * Handles registration and enqueuing of JS and CSS assets.
 * Follows the same pattern as WizardAssetHelper.
 */
class AccordionFormEnhancerAssetHelper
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
	 * Register all accordion form enhancer assets (does not enqueue)
	 *
	 * Call this early (e.g., admin_enqueue_scripts) so assets are available
	 * for enqueuing when needed.
	 *
	 * @return void
	 */
	public function register(): void
	{
		$version = $this->getVersion();

		wp_register_style(
			$this->getStyleHandle(),
			$this->getAssetUrl('assets/css/AccordionFormEnhancer', 'css'),
			[],
			$version
		);

		wp_register_script(
			$this->getDomHelpersHandle(),
			$this->getAssetUrl('assets/js/AccordionFormDomHelpers', 'js'),
			[],
			$version,
			true
		);

		wp_register_script(
			$this->getScriptHandle(),
			$this->getAssetUrl('assets/js/AccordionFormEnhancer', 'js'),
			[$this->getDomHelpersHandle()],
			$version,
			true
		);

		wp_register_script(
			$this->getLoaderHandle(),
			$this->getAssetUrl('assets/js/AccordionFormEnhancerLoader', 'js'),
			[$this->getScriptHandle()],
			$version,
			true
		);
	}

	/**
	 * Enqueue all accordion form enhancer assets with configuration
	 *
	 * @param array<string, mixed> $config Configuration to pass to the loader via wp_localize_script
	 * @return void
	 */
	public function enqueue(array $config = []): void
	{
		wp_enqueue_style($this->getStyleHandle());
		wp_enqueue_script($this->getDomHelpersHandle());
		wp_enqueue_script($this->getScriptHandle());
		wp_enqueue_script($this->getLoaderHandle());

		if (!empty($config)) {
			wp_localize_script(
				$this->getLoaderHandle(),
				'accordionFormEnhancerConfig',
				$config
			);
		}
	}

	/**
	 * Get the style handle
	 *
	 * @return string
	 */
	public function getStyleHandle(): string
	{
		return $this->pluginId . '-accordion-form-enhancer';
	}

	/**
	 * Get the main script handle
	 *
	 * @return string
	 */
	public function getScriptHandle(): string
	{
		return $this->pluginId . '-accordion-form-enhancer';
	}

	/**
	 * Get the DOM helpers script handle
	 *
	 * @return string
	 */
	public function getDomHelpersHandle(): string
	{
		return $this->pluginId . '-accordion-form-dom-helpers';
	}

	/**
	 * Get the loader script handle
	 *
	 * @return string
	 */
	public function getLoaderHandle(): string
	{
		return $this->pluginId . '-accordion-form-enhancer-loader';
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
