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

namespace OneTeamSoftware\WP\AssetFallback;

/**
 * Automatically serves the right asset variant (minified vs unminified) based on
 * SCRIPT_DEBUG / WP_DEBUG, with a graceful fallback when the preferred variant is
 * missing on disk.
 *
 * Consumers should just enqueue one variant (typically `.min.js` / `.min.css`).
 * The filter rewrites the URL at runtime:
 *  - debug on  → swaps to unminified when an unminified file exists
 *  - debug off → swaps to minified   when a minified file exists
 *  - either way, if the requested file is missing it falls back to whatever is on disk
 */
class AssetFallbackHooks
{
	private string $pluginPath;

	private string $pluginUrl;

	private bool $filtersRegistered = false;

	/**
	 * @param string $pluginPath Path to the main plugin file
	 */
	public function __construct(string $pluginPath)
	{
		$cleanPath = $pluginPath;
		$this->pluginPath = dirname($cleanPath);
		$this->pluginUrl = plugins_url('', $cleanPath);
	}

	/**
	 * Register the fallback hooks early via admin_init
	 */
	public function register(): void
	{
		add_action('admin_init', [$this, 'registerFilters'], 1);
		add_action('wp_enqueue_scripts', [$this, 'registerFilters'], 1);
	}

	/**
	 * Register the actual filters.
	 *
	 * Guard is per-instance: each plugin has its own AssetFallbackHooks instance
	 * with its own pluginUrl, so each must register its own filter callback.
	 */
	public function registerFilters(): void
	{
		if ($this->filtersRegistered) {
			return;
		}
		$this->filtersRegistered = true;

		add_filter('script_loader_src', [$this, 'maybeSwapAssetVersion'], 10, 2);
		add_filter('style_loader_src', [$this, 'maybeSwapAssetVersion'], 10, 2);
	}

	/**
	 * Pick the correct asset variant for the current debug mode, falling back
	 * to whichever variant is actually on disk.
	 *
	 * @param string|false $assetUrl    Asset URL (can be false for inline styles)
	 * @param string       $assetHandle Asset handle
	 * @return string|false
	 */
	public function maybeSwapAssetVersion($assetUrl, string $assetHandle)
	{
		if (empty($assetUrl) || !is_string($assetUrl)) {
			return $assetUrl;
		}

		if (strpos($assetUrl, $this->pluginUrl) === false) {
			return $assetUrl;
		}

		$relativePathWithQuery = str_replace($this->pluginUrl . '/', '', $assetUrl);
		$queryStringStart = strpos($relativePathWithQuery, '?');
		$relativePath = $queryStringStart === false ? $relativePathWithQuery : substr($relativePathWithQuery, 0, $queryStringStart);
		$queryString = $queryStringStart === false ? '' : substr($relativePathWithQuery, $queryStringStart);

		// Reject path traversal: the relative path must stay inside the plugin folder.
		if (strpos($relativePath, '..') !== false || strpos($relativePath, "\0") !== false) {
			return $assetUrl;
		}

		$candidates = $this->getVariantCandidates($relativePath);
		if ($candidates === null) {
			return $assetUrl;
		}

		foreach ($candidates as $candidate) {
			if (!file_exists($this->pluginPath . '/' . $candidate)) {
				continue;
			}
			if ($candidate === $relativePath) {
				return $assetUrl;
			}
			return $this->pluginUrl . '/' . $candidate . $queryString;
		}

		return $assetUrl;
	}

	/**
	 * Returns [preferred, alternative] variant paths for a `.js`/`.css` asset,
	 * ordered by debug mode. Null for paths that aren't js/css.
	 *
	 * @return array{0: string, 1: string}|null
	 */
	private function getVariantCandidates(string $path): ?array
	{
		if (!preg_match('/^(.+?)(\.min)?\.(js|css)$/', $path, $match)) {
			return null;
		}
		$base = $match[1];
		$extension = $match[3];
		$minified = $base . '.min.' . $extension;
		$unminified = $base . '.' . $extension;

		return $this->isDebugMode() ? [$unminified, $minified] : [$minified, $unminified];
	}

	/**
	 * Treats both SCRIPT_DEBUG and WP_DEBUG as "prefer unminified".
	 */
	private function isDebugMode(): bool
	{
		return (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) || (defined('WP_DEBUG') && WP_DEBUG);
	}
}
