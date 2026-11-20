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

namespace OneTeamSoftware\WC\Shipping\Hooks\SettingsForm;

/**
 * LoadingOverlayManager
 *
 * Instance-based manager that bridges PHP settings with LoadingOverlay.js.
 */
class LoadingOverlayManager
{
	/**
	 * @var array<string, array<string, mixed>>
	 */
	protected array $configs = [];

	protected bool $enqueued = false;

	protected bool $footerHookAdded = false;

	protected string $assetsUrl;

	protected string $version;

	/**
	 * @param string $assetsUrl URL to assets directory (with trailing slash)
	 * @param string $version   Assets version for cache busting
	 */
	public function __construct(string $assetsUrl, string $version = '1.0.0')
	{
		$this->assetsUrl = $assetsUrl;
		$this->version = $version;
	}

	/**
	 * Register a loading overlay configuration.
	 *
	 * @param string $id
	 * @param array<string, mixed> $options
	 * @return void
	 */
	public function register(string $id, array $options = []): void
	{
		$defaults = [
			'messages' => [
				'Loading...',
				'Please wait...',
				'Working...',
				'Almost there...',
			],
			'submessage' => 'This may take a moment...',
			'rotationInterval' => 2500,
			'spinnerSize' => 64,
			'zIndex' => 100001,
			'autoInit' => true,
		];

		$this->configs[$id] = array_merge($defaults, $options);
	}

	/**
	 * Enqueue assets and schedule initialization script.
	 *
	 * @return void
	 */
	public function boot(): void
	{
		$this->enqueueAssets();

		if ($this->footerHookAdded || empty($this->configs)) {
			return;
		}

		add_action('admin_footer', [$this, 'outputInitScript'], 100);
		$this->footerHookAdded = true;
	}

	/**
	 * Output initialization script in admin footer.
	 *
	 * @return void
	 */
	public function outputInitScript(): void
	{
		if (empty($this->configs)) {
			return;
		}

		$autoInitConfigs = array_filter($this->configs, static fn($c) => $c['autoInit'] ?? true);
		if (empty($autoInitConfigs)) {
			return;
		}

		?>
		<script type="text/javascript">
		(function($) {
			'use strict';

			window.loadingOverlays = window.loadingOverlays || {};

			$(function() {
				if (typeof LoadingOverlay === 'undefined') {
					console.warn('LoadingOverlay class not loaded');
					return;
				}

				var configs = window.loadingOverlayConfigs || {};

				$.each(configs, function(id, config) {
					if (config.autoInit !== false) {
						window.loadingOverlays[id] = new LoadingOverlay($, {
							id: id,
							messages: config.messages || [],
							submessage: config.submessage || '',
							rotationInterval: config.rotationInterval || 2500,
							spinnerSize: config.spinnerSize || 64,
							zIndex: config.zIndex || 100001
						});
					}
				});
			});
		})(jQuery);
		</script>
		<?php
	}

	/**
	 * Enqueue LoadingOverlay JavaScript and localize configs.
	 *
	 * @return void
	 */
	protected function enqueueAssets(): void
	{
		if ($this->enqueued || empty($this->configs)) {
			return;
		}

		$suffix = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';

		wp_enqueue_script(
			'loading-overlay',
			$this->assetsUrl . 'js/LoadingOverlay' . $suffix . '.js',
			['jquery'],
			$this->version,
			true
		);

		wp_localize_script('loading-overlay', 'loadingOverlayConfigs', $this->configs);

		$this->enqueued = true;
	}
}
