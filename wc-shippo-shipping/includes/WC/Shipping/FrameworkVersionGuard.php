<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping;

/**
 * Recommends updates when two carrier plugins on one site ship different MAJOR
 * releases of the shared shipping framework.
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
 * ones that carry the framework, and compares the release each one declares.
 * Copies of the same major work together, so only a different major is worth a
 * merchant's attention (PHP-709).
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

		$labels = self::mismatch();

		if (empty($labels)) {
			return;
		}

		printf(
			'<div class="notice notice-info"><p><strong>%s</strong></p><p>%s</p></div>',
			esc_html__('Keep your shipping plugins up to date', 'one-team-software'),
			esc_html(sprintf(
				/* translators: %s: comma-separated plugin names with their versions. */
				__(
					'These plugins work best together when they are all up to date: %s. '
					. 'Please install any available updates from the Plugins page.',
					'one-team-software'
				),
				implode(', ', $labels)
			))
		);
	}

	/**
	 * Finds the active plugins that declare a framework release and compares the
	 * majors. A plugin that declares none is left out.
	 *
	 * @return array<int, string> Empty when the majors agree, otherwise the name
	 *                            and version of each plugin compared.
	 */
	private static function mismatch(): array
	{
		$majors = [];
		$labels = [];

		foreach (self::activeFrameworks() as $copy) {
			if ($copy['framework'] === 'undeclared') {
				continue;
			}

			$majors[(int) $copy['framework']] = true;
			$labels[] = $copy['name'] . ' ' . $copy['version'];
		}

		return count($majors) > 1 ? $labels : [];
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
	 * Older builds predate the declaration. They cannot state what they ship, so
	 * they get their own marker and take no part in the comparison.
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
