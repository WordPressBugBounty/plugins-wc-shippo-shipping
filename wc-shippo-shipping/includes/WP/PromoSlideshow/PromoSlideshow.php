<?php

declare(strict_types=1);

namespace OneTeamSoftware\WP\PromoSlideshow;

class PromoSlideshow
{
	private const SCRIPT_HANDLE = 'promo-slideshow';
	private const VERSION = '1.0.0';

	private const DEFAULT_OPTIONS = [
		'selector' => '.promo',
		'target' => '#mainform',
		'insertAfter' => '',
		'interval' => 6000,
	];

	private string $prefix;

	/** @var array<string, mixed> */
	private array $options;

	private string $pluginFile;

	private string $jsUrl;

	private string $cssUrl;

	/**
	 * @param string              $prefix     Plugin identifier
	 * @param array<string, mixed> $options    Configuration options
	 * @param string|null         $pluginFile Path to plugin's main file for asset URL resolution
	 */
	public function __construct(string $prefix, array $options = [], ?string $pluginFile = null)
	{
		$this->prefix = $this->sanitizePrefix($prefix);
		$this->options = array_merge(self::DEFAULT_OPTIONS, $options);
		$this->pluginFile = $pluginFile ?? __FILE__;
		$this->jsUrl = $this->detectAssetUrl('js', 'PromoSlideshow');
		$this->cssUrl = $this->detectAssetUrl('css', 'PromoSlideshow');
	}

	/**
	 * Enqueue slideshow assets and return self for chaining.
	 *
	 * @return self
	 */
	public function enqueue(): self
	{
		$this->enqueueScripts();
		return $this;
	}

	/**
	 * Register and enqueue the slideshow CSS and JavaScript assets.
	 *
	 * @return void
	 */
	public function enqueueScripts(): void
	{
		$handle = $this->prefix . '-' . self::SCRIPT_HANDLE;
		$styleHandle = $handle . '-style';

		wp_register_style(
			$styleHandle,
			$this->cssUrl,
			[],
			self::VERSION
		);
		wp_enqueue_style($styleHandle);

		wp_register_script(
			$handle,
			$this->jsUrl,
			[],
			self::VERSION,
			true
		);

		wp_localize_script($handle, 'PromoSlideshowConfig', [
			'selector' => $this->options['selector'],
			'target' => $this->options['target'],
			'insertAfter' => $this->options['insertAfter'],
			'interval' => $this->options['interval'],
		]);

		wp_enqueue_script($handle);
	}

	/**
	 * Sanitize a prefix string to a lowercase alphanumeric-dash format.
	 *
	 * @param string $prefix Raw prefix string
	 * @return string
	 */
	private function sanitizePrefix(string $prefix): string
	{
		$prefix = strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $prefix) ?? $prefix);
		$prefix = preg_replace('/-+/', '-', $prefix) ?? $prefix;
		return trim($prefix, '-');
	}

	/**
	 * Detect the URL for an asset file, preferring minified versions.
	 *
	 * @param string $type Asset type (js or css)
	 * @param string $name Asset file base name
	 * @return string
	 */
	private function detectAssetUrl(string $type, string $name): string
	{
		$useMinified = !defined('SCRIPT_DEBUG') || !SCRIPT_DEBUG;
		$ext = $useMinified ? ".min.{$type}" : ".{$type}";
		$file = "assets/{$type}/{$name}{$ext}";
		$fallbackFile = "assets/{$type}/{$name}" . ($useMinified ? ".{$type}" : ".min.{$type}");

		$pluginDir = dirname($this->pluginFile);

		if (file_exists($pluginDir . '/' . $file)) {
			return plugins_url($file, $this->pluginFile);
		}

		if (file_exists($pluginDir . '/' . $fallbackFile)) {
			return plugins_url($fallbackFile, $this->pluginFile);
		}

		return plugins_url($file, $this->pluginFile);
	}
}
