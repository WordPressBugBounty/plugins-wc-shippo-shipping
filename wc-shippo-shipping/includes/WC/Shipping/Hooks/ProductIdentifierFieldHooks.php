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

namespace OneTeamSoftware\WC\Shipping\Hooks;

use OneTeamSoftware\WC\Shipping\Builder\ItemAlterer;
use WC_Product;
use WC_Product_Variation;

/**
 * adds the manufacturer product / model ID field (customs NS-PID) to products and variations
 *
 * WHY: EU customs require it on every line; WooCommerce has no such field. The SKU (M-PID)
 * and GTIN (S-PID) already have native WooCommerce fields.
 */
class ProductIdentifierFieldHooks
{
	/**
	 * POST name of the variation inputs; WooCommerce's variable_ prefix keeps them apart from the product field
	 */
	public const VARIATION_FIELD_NAME = 'variable_manufacturer_internal_id';

	/**
	 * WHY: every carrier plugin boots this; the field must be rendered and saved only once
	 */
	private const REGISTERED_CONSTANT = 'ONETEAMSOFTWARE_PRODUCT_IDENTIFIER_FIELDS_REGISTERED';

	private string $id;

	/**
	 * constructor
	 *
	 * @param string $id plugin id, used as the text domain
	 */
	public function __construct(string $id)
	{
		$this->id = $id;
	}

	/**
	 * registers product and variation field hooks once per request
	 *
	 * @return void
	 */
	public function register(): void
	{
		if (defined(self::REGISTERED_CONSTANT)) {
			return;
		}
		define(self::REGISTERED_CONSTANT, true);

		add_action('woocommerce_product_options_sku', [$this, 'renderProductField']);
		add_action('woocommerce_admin_process_product_object', [$this, 'saveProductField']);
		add_action('woocommerce_variation_options_pricing', [$this, 'renderVariationField'], 10, 3);
		add_action('woocommerce_admin_process_variation_object', [$this, 'saveVariationField'], 10, 2);
	}

	/**
	 * renders the field on the product inventory tab
	 *
	 * @return void
	 */
	public function renderProductField(): void
	{
		woocommerce_wp_text_input([
			'id' => ItemAlterer::MANUFACTURER_INTERNAL_ID_META_KEY,
			'label' => __('Manufacturer product ID', $this->id),
			'desc_tip' => true,
			'description' => $this->getFieldDescription(),
		]);
	}

	/**
	 * renders the field for one variation
	 *
	 * @param int $loop
	 * @param array $variationData
	 * @param \WP_Post|\WC_Product|int $variation WP_Post from core; some plugins pass a product or an id
	 * @return void
	 */
	public function renderVariationField(int $loop, array $variationData, $variation): void
	{
		woocommerce_wp_text_input([
			'id' => self::VARIATION_FIELD_NAME . $loop,
			'name' => self::VARIATION_FIELD_NAME . '[' . $loop . ']',
			'label' => __('Manufacturer product ID', $this->id),
			'desc_tip' => true,
			'description' => $this->getFieldDescription(),
			'value' => get_post_meta($this->getVariationId($variation), ItemAlterer::MANUFACTURER_INTERNAL_ID_META_KEY, true),
			'wrapper_class' => 'form-row form-row-full',
		]);
	}

	/**
	 * saves the product field; WooCommerce has already verified the product nonce and capability
	 *
	 * @param \WC_Product $product
	 * @return void
	 */
	public function saveProductField(WC_Product $product): void
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by WooCommerce before this action
		if (!isset($_POST[ItemAlterer::MANUFACTURER_INTERNAL_ID_META_KEY]) || !is_string($_POST[ItemAlterer::MANUFACTURER_INTERNAL_ID_META_KEY])) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by WooCommerce before this action
		$value = sanitize_text_field(wp_unslash($_POST[ItemAlterer::MANUFACTURER_INTERNAL_ID_META_KEY]));
		$product->update_meta_data(ItemAlterer::MANUFACTURER_INTERNAL_ID_META_KEY, $value);
	}

	/**
	 * saves the field for one variation; WooCommerce has already verified the nonce and capability
	 *
	 * @param \WC_Product_Variation $variation
	 * @param int $loop
	 * @return void
	 */
	public function saveVariationField(WC_Product_Variation $variation, int $loop): void
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by WooCommerce before this action
		if (!isset($_POST[self::VARIATION_FIELD_NAME]) || !is_array($_POST[self::VARIATION_FIELD_NAME])) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by WooCommerce before this action
		$values = map_deep(wp_unslash($_POST[self::VARIATION_FIELD_NAME]), 'sanitize_text_field');
		if (!isset($values[$loop]) || !is_string($values[$loop])) {
			return;
		}

		$variation->update_meta_data(ItemAlterer::MANUFACTURER_INTERNAL_ID_META_KEY, $values[$loop]);
	}

	/**
	 * returns field help text
	 *
	 * @return string
	 */
	private function getFieldDescription(): string
	{
		return __('Manufacturer\'s own product, model or part number. Required by EU customs for shipments to the European Union.', $this->id);
	}

	/**
	 * returns the variation post id from whatever the action was given
	 *
	 * @param \WP_Post|\WC_Product|int $variation
	 * @return int
	 */
	private function getVariationId($variation): int
	{
		if (is_object($variation) && method_exists($variation, 'get_id')) {
			return (int)$variation->get_id();
		}

		return is_object($variation) ? (int)($variation->ID ?? 0) : (int)$variation;
	}
}
