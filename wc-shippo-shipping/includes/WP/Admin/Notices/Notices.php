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

namespace OneTeamSoftware\WP\Admin\Notices;

class Notices
{
	/**
	 * Library version. Consumers can detect a stale copy loaded by another
	 * plugin (the shared OneTeamSoftware\WP\Admin\Notices\Notices class is
	 * bundled independently per plugin and first-loaded wins) via
	 * defined(Notices::class . '::VERSION') plus version_compare before
	 * calling methods added in newer releases (e.g. enqueueAssets, added
	 * in 1.0.17). Pair with method_exists() guards at call sites.
	 */
	public const VERSION = '1.1.0';

	/**
	 * Handle the dismiss script is attached to; it has no file of its own.
	 */
	private const DISMISS_SCRIPT_HANDLE = 'oneteamsoftware-admin-notices-dismiss';

	/**
	 * Dismisses a notice through its own AJAX action and hides it.
	 *
	 * Delegated, so it covers every dismissible notice on the page, including
	 * one inserted later. The window flag keeps it bound once when several
	 * plugins (each bundling this class) print it.
	 */
	private const DISMISS_SCRIPT = 'if (!window.oneTeamSoftwareNoticeDismissBound) {
	window.oneTeamSoftwareNoticeDismissBound = true;
	jQuery(document).on("click", ".oneteamsoftware.notice .notice-dismiss[data-dismiss-action]", function() {
		var dismissButton = jQuery(this);
		jQuery.post(ajaxurl, {action: dismissButton.attr("data-dismiss-action"), nonce: dismissButton.attr("data-nonce")}).done(function() {
			dismissButton.closest(".oneteamsoftware.notice").slideUp();
		});
	});
}';

	/**
	 * @var bool
	 */
	protected static $assetsEnqueued = false;

	/**
	 * @var string
	 */
	protected $id;

	/**
	 * @var bool
	 */
	protected $displayWithoutNotices;

	/**
	 * @var string
	 */
	protected $type;

	/**
	 * @var string
	 */
	protected $title;

	/**
	 * @var int
	 */
	protected $delay;

	/**
	 * @var bool
	 */
	protected $permanent;

	/**
	 * @var bool
	 */
	protected $dismissible;

	/**
	 * @var int
	 */
	protected $createdAt;

	/**
	 * @var bool
	 */
	protected $dismissed;

	/**
	 * @var array
	 */
	protected $notices;

	/**
	 * @var string
	 */
	protected $dismissAction;

	/**
	 * @var bool
	 */
	protected $loaded;

	/**
	 * constructor
	 *
	 * @param string $id
	 * @param array $properties
	 */
	public function __construct(string $id = 'admin_notices', array $properties = [])
	{
		$this->id = $id;
		$this->displayWithoutNotices = false;
		$this->type = 'error';
		$this->title = '';
		$this->delay = 0;
		$this->permanent = false;
		$this->dismissible = false;
		$this->createdAt = time();
		$this->dismissed = false;
		$this->notices = [];
		$this->dismissAction = $this->id . '_dismiss';
		$this->loaded = false;
		$this->setProperties($properties);

		add_action('wp_ajax_' . $this->dismissAction, [$this, 'dismiss']);
		add_action('admin_notices', [$this, 'display']);
		add_action('shutdown', [$this, 'save']);
		add_filter('wp_redirect', [$this, 'onRedirect'], 100, 2);
	}

	/**
	 * returns requested property
	 *
	 * @param string $property
	 * @return mixed
	 */
	public function __get(string $property)
	{
		if (property_exists($this, $property)) {
			return $this->$property;
		}

		return null;
	}

	/**
	 * sets value of a requested property
	 *
	 * @param string $property
	 * @param mixed $value
	 * @return void
	 */
	public function __set(string $property, $value): void
	{
		if (property_exists($this, $property)) {
			if (is_numeric($this->property)) {
				$this->$property = floatval($value);
			} elseif (is_bool($this->property)) {
				$this->$property = filter_var($value, FILTER_VALIDATE_BOOLEAN);
			} else {
				$this->$property = $value;
			}
		}
	}

	/**
	 * Enqueue notice assets (visual styling CSS + dismiss JS).
	 *
	 * @param string $pluginFile   The main plugin file path (used for URL generation)
	 * @param string $version      Version string for cache busting
	 * @param string $handlePrefix Optional prefix for asset handles
	 * @return void
	 */
	public static function enqueueAssets(string $pluginFile, string $version = '1.0.0', string $handlePrefix = 'oneteamsoftware'): void
	{
		if (self::$assetsEnqueued) {
			return;
		}

		// $pluginFile must be the consumer's main file path — __DIR__ here breaks inside phars.
		// Consumer plugins are expected to register oneteamsoftware/php-wp-asset-fallback,
		// which swaps .min ↔ unminified based on SCRIPT_DEBUG/WP_DEBUG.

		wp_register_style(
			$handlePrefix . '-notices',
			plugins_url('assets/css/Notices.min.css', $pluginFile),
			[],
			$version
		);
		wp_enqueue_style($handlePrefix . '-notices');

		wp_register_script(
			$handlePrefix . '-notice-dismisser',
			plugins_url('assets/js/NoticeDismisser.min.js', $pluginFile),
			['jquery'],
			$version,
			true
		);
		wp_enqueue_script($handlePrefix . '-notice-dismisser');

		self::$assetsEnqueued = true;
	}

	/**
	 * dismisses notice
	 *
	 * @return void
	 */
	public function dismiss(): void
	{
		// Records the current user's own dismissal only (user meta), so any
		// logged-in role may do it.
		if (current_user_can('read') && wp_verify_nonce(sanitize_key(wp_unslash($_REQUEST['nonce'] ?? '')), $this->dismissAction)) {
			$this->load();
			$this->dismissed = true;
			wp_send_json_success();
		}
	}

	/**
	 * adds a notice
	 *
	 * @param string $notice
	 * @param string $noticeKey
	 * @return void
	 */
	public function add(string $notice, ?string $noticeKey = null): void
	{
		if (empty($notice)) {
			return;
		}

		if (empty($noticeKey)) {
			$noticeKey = md5($notice);
		}

		$this->notices[$noticeKey] = $notice;
	}

	/**
	 * replaces all notices with the given list (replaceNotices)
	 *
	 * Unlike add(), this is the CONDITION-notice lifecycle: a stateless caller
	 * recomputes the notice list on every request and replaces it wholesale,
	 * so a resolved condition simply stops supplying content and the notice
	 * disappears on the next display() without any explicit removal. Loads
	 * first, so a same-request replace is never clobbered by the transient
	 * state.
	 *
	 * @param array<int, string> $notices The notices to display, in order.
	 * @return void
	 */
	public function replaceNotices(array $notices): void
	{
		$this->load();

		$this->notices = $notices;
	}

	/**
	 * displays notice
	 *
	 * @return void
	 */
	public function display(): void
	{
		$this->load();

		if (!$this->canDisplay()) {
			return;
		}

		$this->displayNotices();

		if (!$this->permanent) {
			$this->notices = [];
			$this->displayWithoutNotices = false;
		}
	}

	/**
	 * handles redirect
	 *
	 * @param string $location
	 * @param mixed $status
	 * @return string
	 */
	public function onRedirect(string $location, $status): string
	{
		$this->save();

		return $location;
	}

	/**
	 * saves notice
	 *
	 * @return void
	 */
	public function save(): void
	{
		if (!$this->loaded && empty($this->notices) && !$this->displayWithoutNotices) {
			return;
		}

		$cacheKey = $this->getCacheKey();
		delete_transient($cacheKey);

		if (false === empty($this->notices) || $this->displayWithoutNotices) {
			// The transient is shared by every user; dismissal is per user and
			// lives only in user meta. Storing it here let any logged-in role
			// (the dismiss nonce is printed wherever the notice shows) hide a
			// notice from every administrator.
			$sharedProperties = get_object_vars($this);
			unset($sharedProperties['dismissed']);
			set_transient($cacheKey, $sharedProperties);

			if ($this->dismissed) {
				update_user_meta(get_current_user_id(), $cacheKey . '_dismissed', true);
			}
		}
	}

	/**
	 * sets properties
	 *
	 * @param array $properties
	 * @return void
	 */
	private function setProperties(array $properties): void
	{
		foreach ($properties as $property => $value) {
			$this->__set($property, $value);
		}
	}

	/**
	 * loads notices
	 *
	 * @return void
	 */
	private function load(): void
	{
		if ($this->loaded) {
			return;
		}

		$cacheKey = $this->getCacheKey();
		$properties = get_transient($cacheKey, null);
		if (is_array($properties)) {
			// Transients written before dismissal became per-user still carry
			// a shared flag; ignore it.
			unset($properties['dismissed']);
			$this->setProperties($properties);
		}

		if (empty($this->dismissed) && get_user_meta(get_current_user_id(), $cacheKey . '_dismissed', true)) {
			$this->dismissed = true;
		}

		$this->loaded = true;
	}

	/**
	 * returns cache key
	 *
	 * @return string
	 */
	private function getCacheKey(): string
	{
		// slashes are not supported by get_user_meta
		return str_replace('\\', '', get_class($this) . '_' . $this->id);
	}

	/**
	 * returns true when notice can be displayed
	 *
	 * @return boolean
	 */
	private function canDisplay(): bool
	{
		if (!is_admin()) {
			return false;
		}

		if (empty($this->notices) && (!$this->displayWithoutNotices || empty($this->title))) {
			return false;
		}

		if ($this->dismissed) {
			return false;
		}

		return $this->createdAt <= 0 || $this->delay <= 0 || strtotime("-{$this->delay} seconds") >= $this->createdAt;
	}

	/**
	 * displays notices
	 *
	 * @return void
	 */
	private function displayNotices(): void
	{
		$noticeBoxId = $this->id . '_box';
		$noticeBoxClass = 'oneteamsoftware notice notice-' . $this->type . ' ' . $this->type;
		if ($this->permanent && $this->dismissible) {
			$noticeBoxClass .= ' is-dismissible';
		}

		echo '<div id="' . esc_attr($noticeBoxId) . '" class="' . esc_attr($noticeBoxClass) . '">';
		$nonce = wp_create_nonce($this->dismissAction);

		if ($this->permanent && $this->dismissible) {
			echo '<button class="notice-dismiss" data-dismiss-action="' . esc_attr($this->dismissAction) . '" data-nonce="' . esc_attr($nonce) . '">';
			echo '<span class="screen-reader-text">';
			esc_html_e('Dismiss', $this->id);
			echo '</span>';
			echo '</button>';

			$this->addDismissScript();
		}

		if (false === empty($this->title)) {
			echo '<p><strong>';
			echo wp_kses_post($this->title);
			echo '</strong></p>';
		}

		foreach ((array)$this->notices as $notice) {
			echo '<p>';
			echo  wp_kses_post($notice);
			echo '</p>';
		}

		echo '</div>';
	}

	/**
	 * Adds the script that makes the dismiss button work
	 *
	 * On a normal page load it is queued for the footer. Notices rendered into
	 * an admin-ajax response never reach a footer, so there the script is
	 * printed right away, inside the fragment; jQuery runs it on insertion.
	 * It depends on nothing there, because the requesting page already has
	 * jQuery and printing a dependency would load it a second time.
	 *
	 * @return void
	 */
	private function addDismissScript(): void
	{
		if (wp_script_is(self::DISMISS_SCRIPT_HANDLE, 'enqueued')) {
			return;
		}

		$isAjaxFragment = wp_doing_ajax();

		wp_register_script(self::DISMISS_SCRIPT_HANDLE, false, $isAjaxFragment ? [] : ['jquery'], self::VERSION, true);
		wp_enqueue_script(self::DISMISS_SCRIPT_HANDLE);
		wp_add_inline_script(self::DISMISS_SCRIPT_HANDLE, self::DISMISS_SCRIPT);

		if ($isAjaxFragment) {
			wp_print_scripts(self::DISMISS_SCRIPT_HANDLE);
		}
	}
}
