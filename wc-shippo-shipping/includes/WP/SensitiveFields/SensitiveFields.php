<?php

declare(strict_types=1);

namespace OneTeamSoftware\WP\SensitiveFields;

/**
 * Sensitive Fields - PHP API
 *
 * A reusable library for password/sensitive field visibility toggling with blur effect.
 * Provides a PHP API for easy WordPress integration and configuration.
 *
 * Features:
 * - Automatically wraps password fields with show/hide toggle buttons
 * - Applies blur effect to hide sensitive content
 * - Reveals on focus, re-blurs on blur
 * - Toggle button to permanently show/hide
 * - Configurable CSS class prefix for namespacing
 * - Works with any WordPress plugin/theme
 *
 * Usage:
 *   // Basic usage
 *   SensitiveFields::init('my-plugin');
 *
 *   // With custom options
 *   SensitiveFields::init('my-plugin', [
 *       'selector' => '.my-password-field',
 *       'minWidth' => 150,
 *       'refreshEvents' => ['my-ajax-loaded'],
 *   ]);
 *
 *   // In a class context
 *   $sensitiveFields = new SensitiveFields('my-plugin', $options);
 *   $sensitiveFields->register();
 *
 * @package OneTeamSoftware\WP\SensitiveFields
 * @version 1.0.0
 * @author OneTeamSoftware
 * @license MIT
 */
class SensitiveFields
{
	/**
	 * Script handle prefix
	 */
	private const SCRIPT_HANDLE = 'sensitive-fields';

	/**
	 * Script version
	 */
	private const VERSION = '1.0.15';

	/**
	 * Default configuration options
	 */
	private const DEFAULT_OPTIONS = [
		'selector' => 'input[type="password"]',
		'minWidth' => 100,
		'icons' => [
			'show' => '<span class="dashicons dashicons-visibility"></span>',
			'hide' => '<span class="dashicons dashicons-hidden"></span>',
		],
		'refreshEvents' => [],
	];

	/**
	 * Plugin/theme identifier used as CSS class prefix
	 */
	private string $prefix;

	/**
	 * Configuration options
	 *
	 * @var array<string, mixed>
	 */
	private array $options;

	/**
	 * Plugin main file path for resolving asset URLs
	 */
	private string $pluginFile;

	/**
	 * URL to the JS file
	 */
	private string $jsUrl;

	/**
	 * URL to the CSS file
	 */
	private string $cssUrl;

	/**
	 * Whether the script has been registered
	 */
	private static bool $registered = false;

	/**
	 * Static instance for simple usage
	 */
	private static ?self $instance = null;

	/**
	 * Static initializer for simple usage
	 *
	 * @param string $prefix  Plugin/theme identifier
	 * @param array<string, mixed> $options Configuration options
	 * @param string|null $jsUrl   Custom URL to the JS file
	 * @param string|null $cssUrl  Custom URL to the CSS file
	 * @return self
	 */
	public static function init(string $prefix, array $options = [], ?string $jsUrl = null, ?string $cssUrl = null): self
	{
		if (self::$instance === null) {
			self::$instance = new self($prefix, $options, $jsUrl, $cssUrl);
			self::$instance->register();
		}

		return self::$instance;
	}

	/**
	 * Creates a new SensitiveFields instance
	 *
	 * @param string $prefix  Plugin/theme identifier used as CSS class prefix
	 * @param array<string, mixed> $options Configuration options
	 * @param string|null $jsUrl   Custom URL to the JS file (optional)
	 * @param string|null $cssUrl  Custom URL to the CSS file (optional)
	 * @param string|null $pluginFile  Path to the plugin's main file for resolving asset URLs (optional)
	 */
	public function __construct(string $prefix, array $options = [], ?string $jsUrl = null, ?string $cssUrl = null, ?string $pluginFile = null)
	{
		$this->prefix = $this->sanitizePrefix($prefix);
		$this->options = array_merge(self::DEFAULT_OPTIONS, $options);
		$this->pluginFile = $pluginFile ?? __FILE__;
		$this->jsUrl = $jsUrl ?? $this->detectAssetUrl('js', 'SensitiveFields');
		$this->cssUrl = $cssUrl ?? $this->detectAssetUrl('css', 'SensitiveFields');
	}

	/**
	 * Register the script with WordPress
	 *
	 * @return self
	 */
	public function register(): self
	{
		if (self::$registered) {
			return $this;
		}

		add_action('admin_enqueue_scripts', [$this, 'enqueueScripts']);
		add_action('wp_enqueue_scripts', [$this, 'enqueueScripts']);

		self::$registered = true;

		return $this;
	}

	/**
	 * Enqueue the scripts
	 *
	 * @return void
	 */
	public function enqueueScripts(): void
	{
		$handle = $this->prefix . '-' . self::SCRIPT_HANDLE;
		$styleHandle = $handle . '-style';

		// Enqueue Dashicons for the visibility icon
		wp_enqueue_style('dashicons');

		// Register and enqueue the CSS file (before JS)
		wp_register_style(
			$styleHandle,
			$this->cssUrl,
			['dashicons'],
			self::VERSION
		);

		wp_enqueue_style($styleHandle);

		// Register the script
		wp_register_script(
			$handle,
			$this->jsUrl,
			['jquery'],
			self::VERSION,
			true
		);

		// Localize with configuration
		wp_localize_script($handle, 'SensitiveFieldsConfig', $this->getJsConfig());

		// Enqueue
		wp_enqueue_script($handle);

		// Add inline initialization
		wp_add_inline_script($handle, $this->getInitScript(), 'after');
	}

	/**
	 * Manually enqueue (for use outside of WordPress hooks)
	 *
	 * @return self
	 */
	public function enqueue(): self
	{
		$this->enqueueScripts();
		return $this;
	}

	/**
	 * Get the JavaScript configuration array
	 *
	 * @return array<string, mixed>
	 */
	public function getJsConfig(): array
	{
		return [
			'prefix' => $this->prefix,
			'selector' => $this->options['selector'],
			'minWidth' => $this->options['minWidth'],
			'icons' => $this->options['icons'],
			'refreshEvents' => $this->options['refreshEvents'],
		];
	}

	/**
	 * Set custom JS URL
	 *
	 * @param string $url
	 * @return self
	 */
	public function setJsUrl(string $url): self
	{
		$this->jsUrl = $url;
		return $this;
	}

	/**
	 * Set custom CSS URL
	 *
	 * @param string $url
	 * @return self
	 */
	public function setCssUrl(string $url): self
	{
		$this->cssUrl = $url;
		return $this;
	}

	/**
	 * Set configuration option
	 *
	 * @param string $key
	 * @param mixed $value
	 * @return self
	 */
	public function setOption(string $key, $value): self
	{
		$this->options[$key] = $value;
		return $this;
	}

	/**
	 * Get configuration option
	 *
	 * @param string $key
	 * @param mixed $default
	 * @return mixed
	 */
	public function getOption(string $key, $default = null)
	{
		return $this->options[$key] ?? $default;
	}

	/**
	 * Add a refresh event
	 *
	 * @param string $eventName
	 * @return self
	 */
	public function addRefreshEvent(string $eventName): self
	{
		if (!in_array($eventName, $this->options['refreshEvents'], true)) {
			$this->options['refreshEvents'][] = $eventName;
		}
		return $this;
	}

	/**
	 * Get the script handle
	 *
	 * @return string
	 */
	public function getScriptHandle(): string
	{
		return $this->prefix . '-' . self::SCRIPT_HANDLE;
	}

	/**
	 * Get the CSS class prefix
	 *
	 * @return string
	 */
	public function getPrefix(): string
	{
		return $this->prefix;
	}

	/**
	 * Get the version
	 *
	 * @return string
	 */
	public static function getVersion(): string
	{
		return self::VERSION;
	}

	/**
	 * Reset static state (useful for testing)
	 *
	 * @return void
	 */
	public static function reset(): void
	{
		self::$registered = false;
		self::$instance = null;
	}

	/**
	 * Get the inline initialization script
	 *
	 * @return string
	 */
	private function getInitScript(): string
	{
		return 'jQuery(function($) { if (window.SensitiveFields) { SensitiveFields.init(window.SensitiveFieldsConfig); } });';
	}

	/**
	 * Sanitize the prefix to be CSS-safe
	 *
	 * @param string $prefix
	 * @return string
	 */
	private function sanitizePrefix(string $prefix): string
	{
		// Convert to lowercase, replace non-alphanumeric with hyphens
		$prefix = strtolower(preg_replace('/[^a-zA-Z0-9]/', '-', $prefix) ?? $prefix);
		// Remove consecutive hyphens
		$prefix = preg_replace('/-+/', '-', $prefix) ?? $prefix;
		// Trim hyphens from ends
		return trim($prefix, '-');
	}

	/**
	 * Detect asset URL with SCRIPT_DEBUG support
	 *
	 * @param string $type Asset type ('js' or 'css')
	 * @param string $name Asset name without extension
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
