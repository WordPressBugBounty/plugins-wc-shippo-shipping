<?php

/**
 * Plugin Name: Multi-Carrier Shippo Shipping Rates & Address Validation for WooCommerce
 * Plugin URI: https://wordpress.org/plugins/wc-shippo-shipping/
 * Description: Adds Shippo shippping methods to Woocommerce.
 * Version: 1.5.21
 * Tested up to: 6.8
 * Requires PHP: 7.4
 * Author: OneTeamSoftware
 * Author URI: https://1teamsoftware.com/
 * Developer: OneTeamSoftware
 * Developer URI: https://1teamsoftware.com/
 * Text Domain: wc-shippo-shipping
 * Domain Path: /languages
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 *
 * Copyright: © 2025 FlexRC, Canada.
 */

namespace OneTeamSoftware\WC\Shipping;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined('ABSPATH') || exit;

// Shipping framework: 1.0.78
// The exact release of the shared framework this plugin bundles. Another carrier
// plugin reads this line to tell whether the copy WordPress actually loaded is the
// same one (#600). bin/boundary-conformance.sh keeps it equal to the composer pin.

// Two carrier plugins on one site each embed this framework, and PHP keeps
// whichever copy loads first - not necessarily the same copy for every class.
// Report a mix instead of letting one plugin's fixes silently do nothing (#600).
add_action('plugins_loaded', static function (): void {
	if (class_exists(__NAMESPACE__ . '\\FrameworkVersionGuard')) {
		FrameworkVersionGuard::inspect();
	}
}, 5);


if (file_exists(__DIR__ . '/includes/autoloader.php')) {
	include_once(__DIR__ . '/includes/autoloader.php');
}

// Declare HPOS compatibility at include time: WooCommerce fires
// before_woocommerce_init at init:0, before the init:8 boot below runs.
add_action('before_woocommerce_init', static function (): void {
	if (class_exists(FeaturesUtil::class)) {
		FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
	}
});

// Register on `init` (after all plugins loaded) so we can reliably detect the
// PRO edition, and so every __() below runs after WordPress is ready to translate.
add_action('init', static function (): void {
	// If the PRO edition is active it fully supersedes the free plugin: stand
	// aside entirely so only one shipping method (PRO's) registers under the
	// shared `wc-shippo-shipping` id. PluginPro ships only in the PRO plugin.
	if (class_exists(__NAMESPACE__ . '\\PluginPro')) {
		return;
	}

	if (!class_exists(__NAMESPACE__ . '\\Plugin')) {
		return;
	}

	include_once(__DIR__ . '/vendor/autoload.php');

	$plugin = new Plugin(
		__FILE__,
		'Shippo',
		sprintf(
			'<div class="notice notice-info inline"><p>%s<br/><li><a href="%s" target="_blank">%s</a>'
				. '<br/><li><a href="%s" target="_blank">%s</a></p></div>',
			__('Real-time Shippo live shipping rates', 'wc-shippo-shipping'),
			'https://1teamsoftware.com/contact-us/',
			__('Do you have any questions or requests?', 'wc-shippo-shipping'),
			'https://wordpress.org/plugins/wc-shippo-shipping/',
			__('Do you like our plugin and can recommend to others?', 'wc-shippo-shipping')
		),
		'1.5.21',
		static function (): void {
			// phpcs:ignore PSR1.Classes.ClassDeclaration.MissingNamespace, Squiz.Classes.ValidClassName.NotCamelCaps -- Plugin::getShippingMethods() resolves this class as 'ShippingMethod_' . str_replace('-', '_', $id); renaming it stops the method registering.
			class ShippingMethod_wc_shippo_shipping extends ShippingMethod
			{
			}
		}
	);
	$plugin->register();
}, 8);
