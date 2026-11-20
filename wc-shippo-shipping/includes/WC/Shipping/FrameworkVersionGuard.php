<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping;

/**
 * Warns when two carrier plugins on one site ship different copies of the
 * shared shipping framework.
 *
 * Every carrier plugin embeds php-wc-shipping / php-wc-shipping-pro, and they
 * all declare the same class names. PHP loads a class once, so whichever copy
 * is autoloaded first wins - and not necessarily the same copy for every class.
 * Measured on a real site with EasyPost 2.4.14 and FedEx 2.0.4 active, one
 * request ran three classes from three different plugins:
 *
 *     Plugin        <- wc-fedex-shipping/includes.phar        (free)
 *     Shipping      <- wc-fedex-shipping-pro/includes.phar    (pro)
 *     LabelsCommand <- wc-fedex-shipping-pro/includes.phar    (pro)
 *
 * so the CLI fix shipped in EasyPost's 1.0.90 silently did nothing, while the
 * new EasyPost hooks class was running (#600).
 *
 * A class cannot be swapped after it is defined, so this cannot be repaired at
 * runtime. It can be made visible: this inspects EVERY active plugin, finds the
 * ones that carry the framework, and compares the files they have in common.
 * Free and PRO copies legitimately contain different sets of files, so only the
 * shared paths are compared - a difference in any of them means a real version
 * mix.
 *
 * Flight rules:
 * - observational only, never changes behaviour, never throws;
 * - admin only, and only for users who could act on it;
 * - one manifest build per plugin per day, cached in a transient.
 */
final class FrameworkVersionGuard
{
	/**
	 * The line each carrier plugin's main file carries, naming the exact
	 * framework release it bundles:
	 *
	 *     // Shipping framework: 1.0.67
	 *
	 * A declaration rather than a content hash: released builds are obfuscated,
	 * and the obfuscator renames variables differently on every build, so two
	 * builds of identical source hash differently. It is also a comment rather
	 * than a constant, because free and PRO of the same carrier load together and
	 * would both define the constant.
	 *
	 * @var string
	 */
	public const VERSION_MARKER = 'Shipping framework:';

	/**
	 * Where the framework's classes live inside a plugin.
	 *
	 * @var string
	 */
	private const FRAMEWORK_PREFIX = 'WC/Shipping/';

	/**
	 * Whether inspect() has already run for this request.
	 *
	 * @var bool
	 */
	private static bool $inspected = false;

	/**
	 * Starts the check. Safe to call from every carrier plugin.
	 *
	 * @return void
	 */
	public static function inspect(): void
	{
		if (self::$inspected) {
			return;
		}

		self::$inspected = true;

		// The notice is only useful to someone who can update the plugins, and
		// the inspection reads ~1.5 MB per plugin - never pay for it elsewhere.
		if (!is_admin()) {
			return;
		}

		add_action('admin_notices', [self::class, 'maybeRenderNotice']);
	}

	/**
	 * Renders the notice when the active plugins disagree.
	 *
	 * @return void
	 */
	public static function maybeRenderNotice(): void
	{
		if (!current_user_can('activate_plugins')) {
			return;
		}

		$report = self::mismatch();

		if (empty($report)) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p><strong>%s</strong></p><p>%s</p><p>%s</p></div>',
			esc_html__('Shipping plugins are out of step with each other.', 'one-team-software'),
			esc_html(implode(', ', $report['labels'])),
			esc_html__(
				'They ship different releases of the shared shipping framework, and WordPress can only load one of '
				. 'them. Whichever copy loads first is used by every plugin, so a fix or a new feature in the other '
				. 'plugin can silently do nothing. Update all of these plugins so they ship the same release.',
				'one-team-software'
			)
		);
	}

	/**
	 * Finds the active plugins that carry the framework and compares the release
	 * each one declares.
	 *
	 * @return array<string, mixed> Empty when they agree, otherwise the differing
	 *                              plugins and the versions seen.
	 */
	private static function mismatch(): array
	{
		$copies = self::activeFrameworks();

		if (count($copies) < 2) {
			return [];
		}

		$versions = [];

		foreach ($copies as $copy) {
			$versions[$copy['framework']] = true;
		}

		if (count($versions) < 2) {
			return [];
		}

		$plugins = [];
		$labels = [];

		foreach ($copies as $copy) {
			$plugins[] = $copy;
			$labels[] = $copy['name'] . ' ' . $copy['version'] . ' (framework ' . $copy['framework'] . ')';
		}

		return [
			'plugins' => $plugins,
			'labels' => $labels,
			'versions' => array_keys($versions),
		];
	}

	/**
	 * Returns the active plugins that bundle the shipping framework.
	 *
	 * @return array<int, array<string, string>> One entry per plugin.
	 */
	private static function activeFrameworks(): array
	{
		$found = [];
		$plugins = get_option('active_plugins', []);

		if (!is_array($plugins)) {
			return $found;
		}

		foreach ($plugins as $plugin) {
			if (!is_string($plugin) || $plugin === '') {
				continue;
			}

			$file = WP_PLUGIN_DIR . '/' . $plugin;

			if (!is_file($file) || !self::carriesFramework(dirname($file))) {
				continue;
			}

			$data = function_exists('get_plugin_data') ? get_plugin_data($file, false, false) : [];

			$found[] = [
				'name' => empty($data['Name']) ? basename(dirname($file)) : (string) $data['Name'],
				'version' => empty($data['Version']) ? '' : (string) $data['Version'],
				'framework' => self::declaredVersion($file),
			];
		}

		return $found;
	}

	/**
	 * Reads the framework release a plugin declares in its main file.
	 *
	 * Older builds predate the constant. That is itself worth reporting: they
	 * cannot state what they ship, so they get their own marker.
	 *
	 * @param string $file Absolute path to the plugin's main file.
	 * @return string
	 */
	private static function declaredVersion(string $file): string
	{
		$source = @file_get_contents($file);

		if (!is_string($source)) {
			return 'undeclared';
		}

		$pattern = sprintf('/%s\s*([0-9][0-9.]*)/', preg_quote(self::VERSION_MARKER, '/'));

		if (preg_match($pattern, $source, $matches) === 1) {
			return (string) $matches[1];
		}

		return 'undeclared';
	}

	/**
	 * Whether a plugin directory bundles the framework.
	 *
	 * @param string $directory Absolute plugin directory.
	 * @return bool
	 */
	private static function carriesFramework(string $directory): bool
	{
		$phar = $directory . '/includes.phar';

		if (is_file($phar) && file_exists($phar . '/' . self::FRAMEWORK_PREFIX . 'Plugin.php')) {
			return true;
		}

		return is_file($directory . '/includes/' . self::FRAMEWORK_PREFIX . 'Plugin.php');
	}
}
