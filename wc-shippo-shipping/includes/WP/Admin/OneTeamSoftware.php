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

namespace OneTeamSoftware\WP\Admin;

class OneTeamSoftware
{
	/**
	 * AJAX action behind the About page's Activate buttons.
	 *
	 * Vendor-prefixed: this package ships inside several plugins, and a bare
	 * three-letter `ots_` prefix is one any plugin could share. The page script
	 * that posts it is rendered by this same class, so a request never pairs a
	 * page from one copy of the package with a handler from another - no alias
	 * for the pre-rename action is needed.
	 */
	public const ACTIVATE_PLUGIN_AJAX_ACTION = 'oneteamsoftware_activate_plugin';

	/**
	 * Tags and attributes of the product-card icons getSvgIcon() draws.
	 *
	 * The icon is echoed through wp_kses() with this list, so an icon that
	 * gains a shape has to add it here, or the shape is silently dropped.
	 *
	 * @var array<string, array<string, bool>>
	 */
	private const SVG_ICON_ALLOWED_HTML = [
		'svg' => [
			'width' => true,
			'height' => true,
			'viewbox' => true,
			'fill' => true,
			'stroke' => true,
			'stroke-width' => true,
			'stroke-linecap' => true,
			'stroke-linejoin' => true,
		],
		'path' => ['d' => true],
		'polygon' => ['points' => true],
		'polyline' => ['points' => true],
		'rect' => ['x' => true, 'y' => true, 'width' => true, 'height' => true],
		'circle' => ['cx' => true, 'cy' => true, 'r' => true],
		'line' => ['x1' => true, 'y1' => true, 'x2' => true, 'y2' => true],
	];

	/**
	 * Markup the About tab's translated paragraphs carry around their text.
	 *
	 * @var array<string, array<string, bool>>
	 */
	private const ABOUT_TEXT_ALLOWED_HTML = [
		'a' => ['href' => true, 'target' => true, 'rel' => true],
		'strong' => [],
	];

	/**
	 * @var OneTeamSoftware|null
	 */
	private static ?OneTeamSoftware $instance = null;

	/**
	 * @var string
	 */
	private string $mainMenuId;

	/**
	 * @var string
	 */
	private string $author;

	/**
	 * @var bool
	 */
	private bool $isRegistered;

	/**
	 * @var string
	 */
	private string $pluginPath;

	/**
	 * @var string
	 */
	private string $pluginUrl;

	/**
	 * The hosting plugin's text domain (its own slug), injected by the host.
	 *
	 * Never spelled here: this package is shared by every 1TeamSoftware plugin
	 * and would otherwise ship another plugin's brand into the host's build
	 * (wp.org rejects a gettext domain that is not the host's own - #355,
	 * AIG-43). Empty means "ask the host's own header", see textDomain().
	 *
	 * @var string
	 */
	private string $textDomain = '';

	/**
	 * The host plugin's main file, as told by setHostPluginFile(). Used only as
	 * the fallback source for the text domain, so a host that has not injected
	 * it still reads its own declared domain rather than a guess.
	 *
	 * @var string
	 */
	private string $hostPluginFile = '';

	/**
	 * returns instance of the menu
	 *
	 * @param string $hostPluginFile Absolute path to the host plugin's main file.
	 * @param string $textDomain     The host plugin's own text domain, injected by the caller.
	 * @return OneTeamSoftware
	 */
	public static function instance(string $hostPluginFile = '', string $textDomain = ''): OneTeamSoftware
	{
		if (!isset(self::$instance)) {
			self::$instance = new OneTeamSoftware();
		}

		self::$instance->setHostPluginFile($hostPluginFile);
		self::$instance->setTextDomain($textDomain);

		return self::$instance;
	}

	/**
	 * Constructor.
	 *
	 * The host plugin must tell this package where it lives - see
	 * setHostPluginFile(). Until it does, the package can only resolve its own
	 * location, which is inside the host but not the host root, so the icon and
	 * stylesheet URLs are the host's business, not this file's.
	 */
	public function __construct()
	{
		$this->mainMenuId = 'oneteamsoftware';
		$this->author = 'oneteamsoftware';
		$this->isRegistered = false;

		// The host plugin is asked for its main file through setHostPluginFile();
		// that is the only way this package can know where the assets it renders
		// actually live, because the build places the package inside the host.
		//
		// Until it does, fall back to the package's own location via the
		// documented APIs. That answers "where am I" honestly (it is the package
		// directory), and it beats a `dirname(__FILE__, $depth)` guess: a depth
		// count breaks the moment the file moves, and nothing in WordPress
		// promises the layout.
		$packageFile = __FILE__;
		$this->pluginPath = rtrim(str_replace('\\', '/', dirname($packageFile)), '/');
		$this->pluginUrl = '';

		// Hosts that have not called setHostPluginFile() still get the host
		// plugin's directory, resolved from the file's own location: the first
		// segment below the plugins root is the plugin that owns this package.
		// Only constants and string handling here - a consumer's unit test may
		// load this class without WordPress' path helpers defined.
		$packageFileForComparison = preg_replace('#/+#', '/', str_replace('\\', '/', $packageFile));
		$pluginsDirectories = [];
		if (defined('WP_PLUGIN_DIR')) {
			$pluginsDirectories[] = WP_PLUGIN_DIR;
		}
		if (defined('WPMU_PLUGIN_DIR')) {
			$pluginsDirectories[] = WPMU_PLUGIN_DIR;
		}

		foreach ($pluginsDirectories as $pluginsDirectory) {
			$normalisedDirectory = rtrim(preg_replace('#/+#', '/', str_replace('\\', '/', $pluginsDirectory)), '/') . '/';
			if (strpos($packageFileForComparison, $normalisedDirectory) !== 0) {
				continue;
			}

			$hostPluginDirectory = strtok(substr($packageFileForComparison, strlen($normalisedDirectory)), '/');
			if (is_string($hostPluginDirectory) && $hostPluginDirectory !== '') {
				$this->pluginPath = rtrim($normalisedDirectory . $hostPluginDirectory, '/');
			}

			break;
		}

		if ($this->pluginPath !== '' && function_exists('plugin_dir_url')) {
			$this->pluginUrl = rtrim(plugin_dir_url($this->pluginPath . '/index.php'), '/');
		}
	}

	/**
	 * The host plugin's own text domain, injected rather than spelled.
	 *
	 * Falls back to the host's declared `Text Domain:` header when the caller
	 * passed nothing, so a host that has not been updated still translates in
	 * its own domain instead of this package's.
	 *
	 * @return string
	 */
	public function textDomain(): string
	{
		if ($this->textDomain !== '') {
			return $this->textDomain;
		}

		if ($this->hostPluginFile !== '' && function_exists('get_file_data')) {
			$mainFile = $this->hostPluginFile;
			if (is_readable($mainFile)) {
				$header = get_file_data($mainFile, ['TextDomain' => 'Text Domain'], 'plugin');
				if (is_array($header) && isset($header['TextDomain']) && $header['TextDomain'] !== '') {
					$this->textDomain = (string) $header['TextDomain'];
				}
			}
		}

		return $this->textDomain;
	}

	/**
	 * Set the host plugin's text domain explicitly.
	 *
	 * @param string $textDomain The host plugin's own text domain.
	 * @return void
	 */
	public function setTextDomain(string $textDomain): void
	{
		if ($textDomain !== '') {
			$this->textDomain = $textDomain;
		}
	}

	/**
	 * Tell this package which plugin is hosting it.
	 *
	 * The host knows its own main file; the package cannot work it out. Passing
	 * it through plugins_url() is what makes the asset URLs correct even when
	 * the plugin (or this package inside it) is symlinked, because WordPress
	 * tracks symlinked plugin paths itself.
	 *
	 * @param string $hostPluginFile Absolute path to the host plugin's main file.
	 * @return void
	 */
	public function setHostPluginFile(string $hostPluginFile): void
	{
		if ($hostPluginFile === '') {
			return;
		}

		$this->hostPluginFile = $hostPluginFile;

		// The path is the file's own directory; the URL comes from WordPress'
		// APIs for that file. Never this file's own location.
		$this->pluginPath = rtrim(str_replace('\\', '/', dirname($hostPluginFile)), '/');
		if (function_exists('plugins_url')) {
			$this->pluginUrl = rtrim(plugins_url('', $hostPluginFile), '/');
		}
	}

	/**
	 * Registers admin menu and AJAX handlers
	 *
	 * @return void
	 */
	public function register(): void
	{
		if ($this->isRegistered) {
			return;
		}

		$this->isRegistered = true;

		add_action('admin_menu', [$this, 'onAdminMenu'], 2);
		add_action('admin_enqueue_scripts', [$this, 'onAdminEnqueueScripts']);
		add_action('wp_ajax_' . self::ACTIVATE_PLUGIN_AJAX_ACTION, [$this, 'handleActivatePlugin']);
	}

	/**
	 * Enqueue styles on our admin page and hide third-party notices
	 *
	 * @return void
	 */
	public function onAdminEnqueueScripts(): void
	{
		$screen = get_current_screen();
		if (!$screen || $screen->id !== 'toplevel_page_' . $this->mainMenuId) {
			return;
		}

		$this->enqueueScripts();

		// Remove third-party admin notices on our page
		remove_all_actions('admin_notices');
		remove_all_actions('all_admin_notices');
	}

	/**
	 * adds menu to WordPress menu
	 *
	 * @return void
	 */
	public function onAdminMenu(): void
	{
		// backward compatibility with older plugins. Read through $GLOBALS, not
		// `global`: obfuscated builds rename the variable a `global` statement
		// declares, and a renamed global reads as unset.
		if (isset($GLOBALS['admin_page_hooks'][$this->mainMenuId])) {
			return;
		}

		$iconUrl = $this->pluginUrl . '/assets/images/1TeamSoftware-icon.png';

		add_menu_page(
			'1TeamSoftware',
			'1TeamSoftware',
			'manage_options',
			$this->mainMenuId,
			[$this, 'display'],
			$iconUrl,
			26
		);

		add_submenu_page(
			$this->mainMenuId,
			__('About', $this->textDomain),
			__('About', $this->textDomain),
			'manage_options',
			$this->mainMenuId
		);
	}

	/**
	 * adds scripts
	 *
	 * @return void
	 */
	public function enqueueScripts(): void
	{
		// Try preferred version first, fall back to alternative
		$useMinified = !defined('SCRIPT_DEBUG') || !SCRIPT_DEBUG;
		$preferred = $useMinified ? 'OneTeamSoftware.min.css' : 'OneTeamSoftware.css';
		$fallback = $useMinified ? 'OneTeamSoftware.css' : 'OneTeamSoftware.min.css';

		$cssFile = file_exists($this->pluginPath . '/assets/css/' . $preferred) ? $preferred : $fallback;
		$cssPath = $this->pluginPath . '/assets/css/' . $cssFile;

		// The file's own mtime as the version: this package has no version
		// constant of its own, and the stylesheet ships inside whichever plugin
		// hosts it, so the file is the one thing that changes when it does.
		// A host without the file keeps WordPress's default (its own version).
		wp_register_style(
			$this->mainMenuId . '-About',
			$this->pluginUrl . '/assets/css/' . $cssFile,
			[],
			file_exists($cssPath) ? (string) filemtime($cssPath) : false
		);
		wp_enqueue_style($this->mainMenuId . '-About');

		// A real asset, not an inline function string: it can be edited and
		// linted, and nothing here is confused with page output. Printed in the
		// footer after the page markup it binds to and after core's wp.updates
		// ('updates'), which the Install button uses.
		// Try preferred version first, fall back to alternative, exactly as the
		// stylesheet above does.
		$useMinifiedScript = !defined('SCRIPT_DEBUG') || !SCRIPT_DEBUG;
		$preferredScript = $useMinifiedScript ? 'OneTeamSoftware.min.js' : 'OneTeamSoftware.js';
		$fallbackScript = $useMinifiedScript ? 'OneTeamSoftware.js' : 'OneTeamSoftware.min.js';

		$scriptFile = file_exists($this->pluginPath . '/assets/js/' . $preferredScript) ? $preferredScript : $fallbackScript;
		$scriptPath = $this->pluginPath . '/assets/js/' . $scriptFile;

		wp_register_script(
			$this->mainMenuId . '-About',
			$this->pluginUrl . '/assets/js/' . $scriptFile,
			['updates'],
			file_exists($scriptPath) ? (string) filemtime($scriptPath) : false,
			true
		);
		wp_enqueue_script($this->mainMenuId . '-About');

		// Data, not code: wp_json_encode() is WordPress's escaping for a value
		// handed to JavaScript.
		wp_add_inline_script(
			$this->mainMenuId . '-About',
			'window.otsAboutPageConfig = ' . wp_json_encode($this->getAboutPageScriptConfig()) . ';',
			'before'
		);
	}

	/**
	 * handles AJAX plugin activation
	 *
	 * @return void
	 */
	public function handleActivatePlugin(): void
	{
		check_ajax_referer('ots-plugin-action', 'nonce');

		if (!current_user_can('activate_plugins')) {
			wp_send_json_error(['message' => __('Permission denied.', $this->textDomain)]);
		}

		$pluginFile = isset($_POST['plugin_file']) ? sanitize_text_field(wp_unslash($_POST['plugin_file'])) : '';
		if (empty($pluginFile) || validate_file($pluginFile) !== 0) {
			wp_send_json_error(['message' => __('Invalid plugin file.', $this->textDomain)]);
		}

		$result = activate_plugin($pluginFile);
		if (is_wp_error($result)) {
			wp_send_json_error(['message' => $result->get_error_message()]);
		}

		wp_send_json_success();
	}

	// phpcs:disable Generic.Files.LineLength, SlevomatCodingStandard.Files.LineLength -- the page templates below are inline HTML: one-line SVG brand icons and tag runs that read as one line.
	/**
	 * displays OneTeamSoftware page
	 *
	 * @return void
	 */
	public function display(): void
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- selects which tab is shown first; nothing is written.
		$activeTab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'pro';

		?>
		<div class="wrap <?php echo esc_attr($this->mainMenuId); ?>">
			<h1 class="ots-screen-title"><?php echo esc_html('1TeamSoftware'); ?></h1>
			<?php $this->displayHeader(); ?>
			<?php $this->displayTabs($activeTab); ?>
			<?php $this->displayTabContent($activeTab); ?>
		</div>
		<?php
	}

	/**
	 * displays the header with logo, tagline, social links and buttons
	 *
	 * @return void
	 */
	private function displayHeader(): void
	{
		?>
		<div class="ots-header">
			<div class="ots-header-left">
				<img
					src="<?php echo esc_url($this->pluginUrl . '/assets/images/1TeamSoftware-logo.png'); ?>"
					alt="<?php echo esc_attr('1TeamSoftware'); ?>"
					class="ots-header-logo"
				/>
				<div class="ots-header-info">
					<h1 class="ots-header-title"><?php echo esc_html('1TeamSoftware'); ?></h1>
					<p class="ots-header-tagline"><?php echo esc_html__('WordPress & WooCommerce solutions — shipping, performance, cloud storage & more', $this->textDomain); ?></p>
				</div>
			</div>
			<div class="ots-header-right">
				<div class="ots-social-links">
					<a href="<?php echo esc_url('https://x.com/1TeamSoftware'); ?>" target="_blank" rel="noopener noreferrer" title="X (Twitter)">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
					</a>
					<a href="<?php echo esc_url('https://www.instagram.com/1teamsoftware'); ?>" target="_blank" rel="noopener noreferrer" title="Instagram">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
					</a>
					<a href="<?php echo esc_url('https://www.threads.net/@1teamsoftware'); ?>" target="_blank" rel="noopener noreferrer" title="Threads">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.59 12c.025 3.086.718 5.496 2.057 7.164 1.432 1.781 3.632 2.695 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.96-.065-1.174.382-2.22 1.258-2.948.81-.672 1.91-1.055 3.273-1.14 1.12-.07 2.155.04 3.094.306-.03-1.099-.27-1.942-.72-2.505-.494-.617-1.266-.933-2.293-.94h-.03c-.794 0-1.806.27-2.471.742l-1.03-1.636c.963-.663 2.258-1.014 3.501-1.014h.044c1.612.012 2.845.574 3.663 1.67.71.954 1.087 2.267 1.12 3.898v.18c.078.048.155.097.231.148 1.15.773 1.998 1.785 2.453 2.932.703 1.77.752 4.508-1.558 6.776-1.82 1.79-4.07 2.592-7.282 2.614zm.57-8.063c-.907.056-1.58.287-2.005.686-.358.337-.525.746-.498 1.216.043.753.556 1.36 1.41 1.665.488.174 1.07.242 1.638.208 1.097-.06 1.956-.462 2.555-1.197.465-.57.783-1.342.944-2.298-.87-.317-1.864-.46-2.95-.38l-.094.1z"/></svg>
					</a>
					<a href="<?php echo esc_url('https://www.facebook.com/1teamsoftware'); ?>" target="_blank" rel="noopener noreferrer" title="Facebook">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
					</a>
					<a href="<?php echo esc_url('https://www.youtube.com/channel/UC-LJLb30J-Wil61qhhADOgA'); ?>" target="_blank" rel="noopener noreferrer" title="YouTube">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
					</a>
				</div>
				<div class="ots-header-buttons">
					<a href="<?php echo esc_url('https://1teamsoftware.com/contact-us'); ?>" target="_blank" rel="noopener noreferrer" class="ots-btn ots-btn-outline"><?php echo esc_html__('Contact Us', $this->textDomain); ?></a>
					<a href="<?php echo esc_url('https://1teamsoftware.com/woocommerce-extensions/'); ?>" target="_blank" rel="noopener noreferrer" class="ots-btn ots-btn-primary"><?php echo esc_html__('Visit Website', $this->textDomain); ?></a>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * displays tab navigation
	 *
	 * @param string $activeTab
	 * @return void
	 */
	private function displayTabs(string $activeTab): void
	{
		$tabs = [
			'pro' => __('Pro Plugins', $this->textDomain),
			'free' => __('Free Plugins', $this->textDomain),
			'about' => __('About Us', $this->textDomain),
		];

		?>
		<div class="ots-tabs">
			<?php foreach ($tabs as $tabId => $tabLabel) : ?>
				<a
					href="#"
					class="ots-tab<?php echo $activeTab === $tabId ? ' active' : ''; ?>"
					data-tab="<?php echo esc_attr($tabId); ?>"
				><?php echo esc_html($tabLabel); ?></a>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * displays tab content
	 *
	 * @param string $activeTab
	 * @return void
	 */
	private function displayTabContent(string $activeTab): void
	{
		?>
		<div class="ots-tab-content<?php echo $activeTab === 'pro' ? ' active' : ''; ?>" id="ots-tab-pro">
			<?php $this->displayCategoryFilter($this->getProPlugins()); ?>
			<?php $this->displayPluginGrid($this->getProPlugins(), 'pro'); ?>
		</div>
		<div class="ots-tab-content<?php echo $activeTab === 'free' ? ' active' : ''; ?>" id="ots-tab-free">
			<?php $this->displayPluginGrid($this->getFreePluginsList(), 'free'); ?>
		</div>
		<div class="ots-tab-content<?php echo $activeTab === 'about' ? ' active' : ''; ?>" id="ots-tab-about">
			<?php $this->displayAbout(); ?>
		</div>
		<?php
	}

	/**
	 * displays plugin grid
	 *
	 * @param array $plugins
	 * @param string $type
	 * @return void
	 */
	private function displayPluginGrid(array $plugins, string $type): void
	{
		if (empty($plugins)) {
			echo '<p>' . esc_html__('No plugins found.', $this->textDomain) . '</p>';
			return;
		}

		?>
		<div class="ots-plugin-grid">
			<?php foreach ($plugins as $plugin) : ?>
				<?php $this->displayPluginCard($plugin, $type); ?>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * displays category filter pills for the plugin grid
	 *
	 * @param array $plugins
	 * @return void
	 */
	private function displayCategoryFilter(array $plugins): void
	{
		$categories = [];
		foreach ($plugins as $plugin) {
			$category = isset($plugin['category']) ? $plugin['category'] : '';
			if (!empty($category) && !in_array($category, $categories, true)) {
				$categories[] = $category;
			}
		}

		if (empty($categories)) {
			return;
		}

		?>
		<div class="ots-category-filter">
			<button class="ots-category-pill active" data-category="all"><?php echo esc_html__('All', $this->textDomain); ?></button>
			<?php foreach ($categories as $category) : ?>
				<button class="ots-category-pill" data-category="<?php echo esc_attr($category); ?>"><?php echo esc_html($category); ?></button>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * displays a single plugin card
	 *
	 * @param array $plugin
	 * @param string $type
	 * @return void
	 */
	private function displayPluginCard(array $plugin, string $type): void
	{
		$slug = isset($plugin['slug']) ? $plugin['slug'] : '';
		$name = isset($plugin['name']) ? $plugin['name'] : '';
		$description = isset($plugin['description']) ? $plugin['description'] : '';
		$status = $this->getPluginStatus($slug);
		$icon = isset($plugin['icon']) ? $plugin['icon'] : 'box';
		$category = isset($plugin['category']) ? $plugin['category'] : '';

		?>
		<div class="ots-plugin-card"<?php echo !empty($category) ? ' data-category="' . esc_attr($category) . '"' : ''; ?>>
			<div class="ots-plugin-card-header">
				<div class="ots-plugin-icon">
					<?php echo wp_kses($this->getSvgIcon($icon), self::SVG_ICON_ALLOWED_HTML); ?>
				</div>
				<h3 class="ots-plugin-name"><?php echo esc_html($name); ?></h3>
			</div>
			<p class="ots-plugin-description"><?php echo esc_html($description); ?></p>
			<div class="ots-plugin-card-footer">
				<div class="ots-plugin-badges">
					<?php if ($type === 'pro') : ?>
						<span class="ots-plugin-badge pro"><?php echo esc_html__('PRO', $this->textDomain); ?></span>
					<?php else : ?>
						<span class="ots-plugin-badge free"><?php echo esc_html__('FREE', $this->textDomain); ?></span>
					<?php endif; ?>
					<?php if ($status === 'active' || $status === 'installed') : ?>
						<span class="ots-plugin-badge installed"><?php echo esc_html__('INSTALLED', $this->textDomain); ?></span>
					<?php endif; ?>
				</div>
				<div class="ots-plugin-actions">
					<?php $this->displayPluginAction($plugin, $type, $status); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * displays the action button for a plugin
	 *
	 * @param array $plugin
	 * @param string $type
	 * @param string $status
	 * @return void
	 */
	private function displayPluginAction(array $plugin, string $type, string $status): void
	{
		$slug = isset($plugin['slug']) ? $plugin['slug'] : '';
		$settingsUrl = isset($plugin['settings_url']) ? $plugin['settings_url'] : '';
		$productUrl = isset($plugin['product_url']) ? $plugin['product_url'] : '';

		if ($status === 'active' && !empty($settingsUrl)) {
			$settingsUrl = admin_url($settingsUrl);
			?>
			<a href="<?php echo esc_url($settingsUrl); ?>" class="ots-plugin-action view"><?php echo esc_html__('Settings', $this->textDomain); ?> &rarr;</a>
			<?php
		} elseif ($status === 'installed') {
			$pluginFile = $this->getPluginFile($slug);
			if (!empty($pluginFile)) {
				?>
				<button type="button" class="ots-plugin-action install ots-activate-btn" data-plugin-file="<?php echo esc_attr($pluginFile); ?>"><?php echo esc_html__('Activate', $this->textDomain); ?></button>
				<?php
			}
		} else {
			// Not installed
			if ($type === 'pro') {
				?>
				<a href="<?php echo esc_url($productUrl); ?>" target="_blank" rel="noopener noreferrer" class="ots-plugin-action get"><?php echo esc_html__('Get Plugin', $this->textDomain); ?> &rarr;</a>
				<?php
			} else {
				?>
				<button type="button" class="ots-plugin-action install ots-install-btn" data-slug="<?php echo esc_attr($slug); ?>"><?php echo esc_html__('Install', $this->textDomain); ?></button>
				<?php
			}
		}
	}

	/**
	 * displays the About tab content
	 *
	 * @return void
	 */
	private function displayAbout(): void
	{
		?>
		<div class="ots-about-grid">
			<div class="ots-about-main">
				<div class="ots-about-card">
					<h2><?php echo esc_html__('About Us', $this->textDomain); ?></h2>
					<?php foreach ($this->getAboutParagraphs() as $paragraph) : ?>
						<p><?php echo wp_kses($paragraph, self::ABOUT_TEXT_ALLOWED_HTML); ?></p>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="ots-about-sidebar">
				<div class="ots-about-card">
					<h2><?php echo esc_html__('Get In Touch', $this->textDomain); ?></h2>
					<p><?php echo esc_html__('We are always here to help you with any of our great WooCommerce extensions, as well as with any customization or project you have in mind!', $this->textDomain); ?></p>
					<ul class="ots-contact-list">
						<li>
							<a href="<?php echo esc_url('https://1teamsoftware.com/contact-us'); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Website Contact Form', $this->textDomain); ?></a>
						</li>
						<li>
							<a href="<?php echo esc_url('https://www.facebook.com/1teamsoftware'); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('Facebook Page', $this->textDomain); ?></a>
						</li>
						<li>
							<a href="<?php echo esc_url('https://www.instagram.com/1teamsoftware'); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html('Instagram'); ?></a>
						</li>
						<li>
							<a href="<?php echo esc_url('https://www.threads.net/@1teamsoftware'); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html('Threads'); ?></a>
						</li>
						<li>
							<a href="<?php echo esc_url('https://x.com/1TeamSoftware'); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html('X (Twitter)'); ?></a>
						</li>
						<li>
							<a href="<?php echo esc_url('https://www.youtube.com/channel/UC-LJLb30J-Wil61qhhADOgA'); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__('YouTube Channel', $this->textDomain); ?></a>
						</li>
					</ul>
				</div>
			</div>
		</div>
		<?php
	}

	// phpcs:enable Generic.Files.LineLength, SlevomatCodingStandard.Files.LineLength

	/**
	 * The About tab's paragraphs, each one translatable sentence whose link or
	 * brand markup sits outside the translated text as sprintf() arguments.
	 *
	 * @return array<int, string> Paragraph markup, escaped at the echo against ABOUT_TEXT_ALLOWED_HTML.
	 */
	private function getAboutParagraphs(): array
	{
		$extensionsLink = '<a href="' . esc_url('https://1teamsoftware.com/woocommerce-extensions/') . '" target="_blank" rel="noopener noreferrer">';
		$contactLink = '<a href="' . esc_url('https://1teamsoftware.com/contact-us') . '" target="_blank" rel="noopener noreferrer">';

		// phpcs:disable Generic.Files.LineLength, SlevomatCodingStandard.Files.LineLength -- each is one translatable string, which gettext needs whole.
		return [
			sprintf(
				/* translators: %1$s: opening <strong> tag, %2$s: closing </strong> tag */
				esc_html__('%1$s1TeamSoftware%2$s specializes in providing elegant solutions for complex e-commerce challenges. We have over 15 years of software development experience as well as many years of hands on e-commerce experience, which makes us an ideal solutions provider for your e-commerce needs.', $this->textDomain),
				'<strong>',
				'</strong>'
			),
			sprintf(
				/* translators: %1$s: opening link tag, %2$s: closing link tag */
				esc_html__('We develop and publish unique and helpful free and premium %1$sWooCommerce plugins%2$s that will help to boost your sales while reducing your operation expenses.', $this->textDomain),
				$extensionsLink,
				'</a>'
			),
			sprintf(
				/* translators: %1$s: opening link tag, %2$s: closing link tag */
				esc_html__('Customer satisfaction is our top priority, so we are always working hard to address any customers\' requirements and provide %1$srapid support%2$s at every step.', $this->textDomain),
				$contactLink,
				'</a>'
			),
			sprintf(
				/* translators: %1$s: opening link tag, %2$s: closing link tag */
				esc_html__('We are continually listening to the needs of our customers, so our %1$sWooCommerce plugins%2$s are constantly evolving into more feature-rich and solid products.', $this->textDomain),
				$extensionsLink,
				'</a>'
			),
			sprintf(
				/* translators: %1$s: opening <strong> tag, %2$s: closing </strong> tag */
				esc_html__('%1$s1TeamSoftware%2$s strives to provide best quality useful products and support, so we guarantee your satisfaction by offering 30-day money back guarantee and hassle-free updates.', $this->textDomain),
				'<strong>',
				'</strong>'
			),
		];
		// phpcs:enable Generic.Files.LineLength, SlevomatCodingStandard.Files.LineLength
	}

	/**
	 * What the page script needs from PHP: the activation nonce and its
	 * translated button labels and messages.
	 *
	 * @return array<string, mixed>
	 */
	private function getAboutPageScriptConfig(): array
	{
		return [
			'nonce' => wp_create_nonce('ots-plugin-action'),
			'activatePluginAction' => self::ACTIVATE_PLUGIN_AJAX_ACTION,
			'i18n' => [
				'activating' => __('Activating...', $this->textDomain),
				'activate' => __('Activate', $this->textDomain),
				'activationFailed' => __('Activation failed.', $this->textDomain),
				'installing' => __('Installing...', $this->textDomain),
				'install' => __('Install', $this->textDomain),
				'installationFailed' => __('Installation failed.', $this->textDomain),
			],
		];
	}


	// phpcs:disable SlevomatCodingStandard.Functions.FunctionLength.FunctionLength -- curated promo data list, not logic; the length is inherent.
	// phpcs:disable Generic.Files.LineLength.TooLong -- each description is one translatable string, which gettext needs whole.
	/**
	 * returns the list of pro plugins
	 *
	 * @return array
	 */
	private function getProPlugins(): array
	{
		return [
			// AI & Automation
			[
				'slug' => 'ai-gateway-pro',
				'name' => 'AI Gateway PRO',
				'description' => __('Let AI assistants run your store over MCP - read data, create orders, update shipping - governed by roles, scopes and an audit trail, with undo.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/ai-gateway-pro/',
				'settings_url' => 'admin.php?page=ai-gateway',
				'icon' => 'lightning',
				'category' => __('AI & Automation', $this->textDomain),
			],
			// Media & Performance
			[
				'slug' => 'wp-cloudsync-master',
				'name' => 'CloudSync Master Pro',
				'description' => __('Offload media to Cloudflare R2, Amazon S3, Google Cloud & more. Zero egress fees, automatic sync, and seamless WP Offload Media migration.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/cloudsync-master-pro/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'cloud',
				'category' => __('Media & Performance', $this->textDomain),
			],
			// Shipping Rates
			[
				'slug' => 'wc-chitchats-shipping-pro',
				'name' => 'ChitChats Shipping PRO',
				'description' => __('Advanced ChitChats shipping integration with live rates, label printing, and shipment tracking.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-chitchats-shipping-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc-chitchats-shipping',
				'icon' => 'shipping',
				'category' => __('Shipping Rates', $this->textDomain),
			],
			[
				'slug' => 'wc-fedex-shipping-pro',
				'name' => 'FedEx Shipping PRO',
				'description' => __('Advanced FedEx shipping with live rates, label generation, address validation, and shipment tracking.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-fedex-shipping-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc-fedex-shipping',
				'icon' => 'shipping',
				'category' => __('Shipping Rates', $this->textDomain),
			],
			[
				'slug' => 'wc-easypost-shipping-pro',
				'name' => 'Multi-Carrier EasyPost Shipping PRO',
				'description' => __('Multi-carrier shipping via EasyPost with live rates, label printing, and shipment tracking.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-easypost-shipping-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc-easypost-shipping',
				'icon' => 'shipping',
				'category' => __('Shipping Rates', $this->textDomain),
			],
			[
				'slug' => 'wc-shipengine-shipping-pro',
				'name' => 'Multi-Carrier ShipEngine Shipping PRO',
				'description' => __('Access deeply discounted rates across multiple carriers with label printing and tracking.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-shipengine-shipping-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc-shipengine-shipping',
				'icon' => 'shipping',
				'category' => __('Shipping Rates', $this->textDomain),
			],
			[
				'slug' => 'wc-shipmondo-shipping-pro',
				'name' => 'Multi-Carrier Shipmondo Shipping PRO',
				'description' => __('Multi-carrier Shipmondo shipping with live rates, labels, and tracking for WooCommerce.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-shipmondo-shipping-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc-shipmondo-shipping',
				'icon' => 'shipping',
				'category' => __('Shipping Rates', $this->textDomain),
			],
			[
				'slug' => 'wc-shippo-shipping-pro',
				'name' => 'Multi-Carrier Shippo Shipping PRO',
				'description' => __('Multi-carrier Shippo shipping with live rates, label printing, address validation, and tracking.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-shippo-shipping-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc-shippo-shipping',
				'icon' => 'shipping',
				'category' => __('Shipping Rates', $this->textDomain),
			],
			[
				'slug' => 'wc-shipstation-shipping-pro',
				'name' => 'Multi-Carrier ShipStation Shipping PRO',
				'description' => __('Advanced ShipStation integration with live shipping rates, labels, and tracking.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-shipstation-shipping-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc-shipstation-shipping',
				'icon' => 'shipping',
				'category' => __('Shipping Rates', $this->textDomain),
			],
			[
				'slug' => 'wc-stallionexpress-shipping-pro',
				'name' => 'Stallion Express Shipping PRO',
				'description' => __('Stallion Express shipping integration with live rates, label printing, and tracking.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-stallionexpress-shipping-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc-stallionexpress-shipping',
				'icon' => 'shipping',
				'category' => __('Shipping Rates', $this->textDomain),
			],
			// Order Fulfillment
			[
				'slug' => 'wc-shipping-discount',
				'name' => 'Shipping Discount',
				'description' => __('Configurable shipping discount rules based on the amount spent for items with a given shipping class.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-shipping-discount/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'tag',
				'category' => __('Order Fulfillment', $this->textDomain),
			],
			[
				'slug' => 'wc-shipping-manifests-pro',
				'name' => 'Shipping Manifests PRO',
				'description' => __('Generate and print shipping manifests for your WooCommerce orders.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-shipping-manifests-pro/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'shipping',
				'category' => __('Order Fulfillment', $this->textDomain),
			],
			[
				'slug' => 'wc-flexible-shipping-per-package-pro',
				'name' => 'Flexible Shipping Per Package PRO',
				'description' => __('Define flexible shipping rules per package with table rate shipping for WooCommerce.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-flexible-shipping-per-package-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc-flexible-shipping-per-package',
				'icon' => 'box',
				'category' => __('Order Fulfillment', $this->textDomain),
			],
			[
				'slug' => 'wc-free-shipping-per-package-pro',
				'name' => 'Free Shipping Per Package PRO',
				'description' => __('Define flexible free shipping scenarios for individual cart shipping packages.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-free-shipping-per-package-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc-free-shipping-per-package-pro',
				'icon' => 'box',
				'category' => __('Order Fulfillment', $this->textDomain),
			],
			[
				'slug' => 'wc-instant-shipping-labels-pro',
				'name' => 'Instant Shipping Labels PRO',
				'description' => __('Instantly generate and print shipping labels for WooCommerce orders.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-instant-shipping-labels-pro/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'shipping',
				'category' => __('Order Fulfillment', $this->textDomain),
			],
			[
				'slug' => 'wc-merge-shipping-packages',
				'name' => 'Merge Shipping Packages',
				'description' => __('Merge multiple shipping packages into one to simplify checkout and reduce shipping costs.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-merge-shipping-packages/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'box',
				'category' => __('Order Fulfillment', $this->textDomain),
			],
			[
				'slug' => 'wc-package-orders',
				'name' => 'Package Orders',
				'description' => __('Automatically split WooCommerce orders into separate packages for multi-vendor fulfillment.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-package-orders/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'box',
				'category' => __('Order Fulfillment', $this->textDomain),
			],
			[
				'slug' => 'wc-shipping-packages',
				'name' => 'Shipping Packages',
				'description' => __('Group products into separate shipping packages by vendor, shipping class, or custom rules.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-shipping-packages/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc_shipping_packages',
				'icon' => 'box',
				'category' => __('Order Fulfillment', $this->textDomain),
			],
			// Marketplace
			[
				'slug' => 'wc-shipping-labels-for-wcfm-pro',
				'name' => 'Shipping Labels for WCFM PRO',
				'description' => __('Generate shipping labels for WCFM WooCommerce Multivendor Marketplace orders.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-shipping-labels-for-wcfm-pro/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'marketplace',
				'category' => __('Marketplace', $this->textDomain),
			],
			[
				'slug' => 'wc-shipping-labels-for-dokan-pro',
				'name' => 'Shipping Labels for Dokan PRO',
				'description' => __('Generate shipping labels for Dokan WooCommerce Multivendor Marketplace orders.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-shipping-labels-for-dokan-pro/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'marketplace',
				'category' => __('Marketplace', $this->textDomain),
			],
			[
				'slug' => 'wc-shipping-labels-for-multivendorx-pro',
				'name' => 'Shipping Labels for MultiVendorX PRO',
				'description' => __('Generate shipping labels for MultiVendorX WooCommerce Multivendor Marketplace orders.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/shipping-labels-for-multivendorx-woocommerce-multivendor-marketplace-pro/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'marketplace',
				'category' => __('Marketplace', $this->textDomain),
			],
			[
				'slug' => 'wc-marketplace-cart',
				'name' => 'Marketplace Cart',
				'description' => __('Enable marketplace-style cart with separate vendor carts and checkout for WooCommerce.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-marketplace-cart/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc_shipping_packages',
				'icon' => 'marketplace',
				'category' => __('Marketplace', $this->textDomain),
			],
			[
				'slug' => 'wc-marketplace-cart-pay-for-selected-items',
				'name' => 'Pay For Selected Items Add-On',
				'description' => __('Allow customers to select and pay for specific items in their marketplace cart.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-marketplace-cart-pay-for-selected-items/',
				'settings_url' => 'admin.php?page=wc-settings&tab=shipping&section=wc_shipping_packages',
				'icon' => 'shopping',
				'category' => __('Marketplace', $this->textDomain),
			],
			// Inventory
			[
				'slug' => 'wc-inventory-synchronization',
				'name' => 'Dropshipping Inventory Synchronization',
				'description' => __('Synchronize product inventory from suppliers via CSV, XML, or API feeds for dropshipping.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-inventory-synchronization/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'gear',
				'category' => __('Inventory', $this->textDomain),
			],
			[
				'slug' => 'wc-inventory-synchronization-shopify-pro',
				'name' => 'Inventory Sync from Shopify',
				'description' => __('Synchronize product inventory from Shopify stores to WooCommerce.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-inventory-synchronization-shopify-pro/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'gear',
				'category' => __('Inventory', $this->textDomain),
			],
			// Product & Store
			[
				'slug' => 'wc-products-visibility-pro',
				'name' => 'Products and Variations Visibility PRO',
				'description' => __('Hide or show WooCommerce products and variations based on flexible conditions — user roles, location, purchase history, and more.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-products-visibility-pro/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'eye',
				'category' => __('Product & Store', $this->textDomain),
			],
			[
				'slug' => 'wc-radio-buttons-pro',
				'name' => 'Radio Buttons and Swatches PRO',
				'description' => __('Replace dropdown boxes with beautiful radio buttons and swatches for product variations.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/variations-radio-buttons-for-woocommerce-pro/',
				'settings_url' => 'admin.php?page=oneteamsoftware',
				'icon' => 'shopping',
				'category' => __('Product & Store', $this->textDomain),
			],
			[
				'slug' => 'wc-sticky-product-bar-pro',
				'name' => 'Sticky Product Bar PRO',
				'description' => __('Highly configurable sticky bar showing product title, price, rating and Add to Cart / Checkout button.', $this->textDomain),
				'product_url' => 'https://1teamsoftware.com/product/woocommerce-sticky-product-bar-pro/',
				'settings_url' => 'admin.php?page=wc-settings&tab=wc-sticky-product-bar',
				'icon' => 'shopping',
				'category' => __('Product & Store', $this->textDomain),
			],
		];
	}
	// phpcs:enable Generic.Files.LineLength.TooLong
	// phpcs:enable SlevomatCodingStandard.Functions.FunctionLength.FunctionLength

	/**
	 * returns a list of free plugins formatted for display
	 *
	 * @return array
	 */
	private function getFreePluginsList(): array
	{
		$cacheKey = 'oneteamsoftware_free_plugins';
		$plugins = get_transient($cacheKey);
		if (!empty($plugins)) {
			return $plugins;
		}

		// An unreachable wordpress.org makes plugins_api() wait out its HTTP
		// timeout, and this list renders on every view of the page. Remember
		// the failure for an hour so the next views do not wait again.
		$failureCacheKey = $cacheKey . '_unavailable';
		if (get_transient($failureCacheKey)) {
			return [];
		}

		$plugins = $this->getFreePlugins();
		if (empty($plugins)) {
			set_transient($failureCacheKey, 1, HOUR_IN_SECONDS);

			return [];
		}

		$formattedPlugins = [];
		foreach ($plugins as $plugin) {
			if (empty($plugin['name']) || empty($plugin['slug'])) {
				continue;
			}

			$formattedPlugins[] = [
				'slug' => $plugin['slug'],
				'name' => $plugin['name'],
				'description' => isset($plugin['short_description']) ? $plugin['short_description'] : '',
				'settings_url' => 'admin.php?page=' . $plugin['slug'],
				'icon' => 'box',
			];
		}

		set_transient($cacheKey, $formattedPlugins, 24 * HOUR_IN_SECONDS);

		return $formattedPlugins;
	}

	/**
	 * returns a list of free plugins from WordPress.org API
	 *
	 * @return array
	 */
	private function getFreePlugins(): array
	{
		$args = (object)[
			'author' => $this->author,
			'per_page' => '120',
			'page' => '1',
			'fields' => ['slug', 'name', 'version', 'downloaded', 'active_installs', 'homepage', 'short_description'],
		];

		// Core's plugins_api() rather than a hand-rolled POST: it talks to the
		// API over HTTPS and returns objects that WordPress built itself. The
		// previous implementation POSTed to http://api.wordpress.org and ran
		// unserialize() on the response body, so anyone able to answer that
		// cleartext request could hand this site a crafted PHP object graph.
		if (!function_exists('plugins_api')) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		}

		$data = plugins_api('query_plugins', (array) $args);
		if (is_wp_error($data)) {
			return [];
		}

		$plugins = [];

		if (isset($data->plugins) && (count($data->plugins) > 0)) {
			foreach ($data->plugins as $pluginData) {
				$pluginData = json_decode(json_encode($pluginData), true);
				$plugins[$pluginData['slug']] = $pluginData;
			}
		}

		return $plugins;
	}

	/**
	 * returns the status of a plugin
	 *
	 * @param string $slug
	 * @return string
	 */
	private function getPluginStatus(string $slug): string
	{
		if (empty($slug)) {
			return 'not_installed';
		}

		if (!function_exists('get_plugins')) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$allPlugins = get_plugins();
		foreach ($allPlugins as $pluginFile => $pluginData) {
			// Match by directory name (first segment of plugin file path)
			$pluginDir = explode('/', $pluginFile)[0];
			if ($pluginDir === $slug) {
				if (is_plugin_active($pluginFile)) {
					return 'active';
				}
				return 'installed';
			}
		}

		return 'not_installed';
	}

	/**
	 * returns the activation URL for a plugin
	 *
	 * @param string $slug
	 * @return string
	 */
	private function getPluginActivateUrl(string $slug): string
	{
		if (!function_exists('get_plugins')) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$allPlugins = get_plugins();
		foreach ($allPlugins as $pluginFile => $pluginData) {
			$pluginDir = explode('/', $pluginFile)[0];
			if ($pluginDir === $slug) {
				return wp_nonce_url(
					admin_url('plugins.php?action=activate&plugin=' . urlencode($pluginFile)),
					'activate-plugin_' . $pluginFile
				);
			}
		}

		return '';
	}

	/**
	 * returns the plugin file path for a given slug
	 *
	 * @param string $slug
	 * @return string
	 */
	private function getPluginFile(string $slug): string
	{
		if (!function_exists('get_plugins')) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$allPlugins = get_plugins();
		foreach ($allPlugins as $pluginFile => $pluginData) {
			$pluginDir = explode('/', $pluginFile)[0];
			if ($pluginDir === $slug) {
				return $pluginFile;
			}
		}

		return '';
	}

	/**
	 * returns an SVG icon string for the given icon type
	 *
	 * @param string $type
	 * @return string
	 */
	private function getSvgIcon(string $type): string
	{
		// phpcs:disable Generic.Files.LineLength
		$svgOpen = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" '
			. 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">';
		$svgClose = '</svg>';

		$shapes = [
			'lightning' => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
			'cloud' => '<path d="M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z"/>',
			'shipping' => '<rect x="1" y="3" width="15" height="13"/>'
				. '<polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>'
				. '<circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
			'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>'
				. '<circle cx="12" cy="12" r="3"/>',
			'gear' => '<circle cx="12" cy="12" r="3"/>'
				. '<path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 '
				. '2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 '
				. '1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09'
				. 'A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06'
				. 'a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06'
				. 'A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3'
				. 'a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9'
				. 'a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 '
				. '2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68'
				. 'a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09'
				. 'a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06'
				. 'a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06'
				. 'a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21'
				. 'a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
			'shopping' => '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>'
				. '<line x1="3" y1="6" x2="21" y2="6"/>'
				. '<path d="M16 10a4 4 0 0 1-8 0"/>',
			'box' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4'
				. 'A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4'
				. 'A2 2 0 0 0 21 16z"/>'
				. '<polyline points="3.27 6.96 12 12.01 20.73 6.96"/>'
				. '<line x1="12" y1="22.08" x2="12" y2="12"/>',
			'marketplace' => '<rect x="3" y="3" width="7" height="7"/>'
				. '<rect x="14" y="3" width="7" height="7"/>'
				. '<rect x="14" y="14" width="7" height="7"/>'
				. '<rect x="3" y="14" width="7" height="7"/>',
			'tag' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10'
				. 'l8.59 8.59a2 2 0 0 1 0 2.82z"/>'
				. '<line x1="7" y1="7" x2="7.01" y2="7"/>',
		];
		// phpcs:enable Generic.Files.LineLength

		$key = isset($shapes[$type]) ? $type : 'box';

		return $svgOpen . $shapes[$key] . $svgClose;
	}
}
