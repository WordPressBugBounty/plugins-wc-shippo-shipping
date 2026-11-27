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

namespace OneTeamSoftware\WC\Shipping\Builder;

class ItemAlterer
{
	/**
	 * product meta key holding the manufacturer product / model ID (NS-PID)
	 */
	public const MANUFACTURER_INTERNAL_ID_META_KEY = '_manufacturer_internal_id';

	/**
	 * returns a product (or false) for a given product id
	 *
	 * @var callable
	 */
	private $getProductById;

	/**
	 * constructor
	 *
	 * @param callable|null $getProductById returns a product (or false) for a product id; defaults to wc_get_product
	 */
	public function __construct(?callable $getProductById = null)
	{
		$this->getProductById = $getProductById ?? 'wc_get_product';
	}

	/**
	 * alters a given item
	 *
	 * @param array $item
	 * @param array $data
	 * @return array
	 */
	public function alter(array $item, array $data): array
	{
		// WHY: product values must be in place before the plugin defaults fill what is still empty
		$item = $this->addProductIdentifiers($item);

		if (empty($item['origin_country'])) {
			$item['origin_country'] = $data['defaultCountryOfOrigin'] ?? '';
		}

		if (empty($item['currency'])) {
			$item['currency'] = $data['currency'] ?? 'USD';
		}

		if (empty($item['tariff'])) {
			$item['tariff'] = $data['defaultTariff'] ?? '';
		}

		if (empty($item['manufacturer'])) {
			$item['manufacturer'] = $data['defaultManufacturer'] ?? '';
		}

		if (empty($item['manufacturer_name'])) {
			$item['manufacturer_name'] = $data['defaultManufacturerName'] ?? '';
		}

		if (empty($item['manufacturer_address1'])) {
			$item['manufacturer_address1'] = $data['defaultManufacturerAddress1'] ?? '';
		}

		if (empty($item['manufacturer_address2'])) {
			$item['manufacturer_address2'] = $data['defaultManufacturerAddress2'] ?? '';
		}

		if (empty($item['manufacturer_city'])) {
			$item['manufacturer_city'] = $data['defaultManufacturerCity'] ?? '';
		}

		if (empty($item['manufacturer_province_code'])) {
			$item['manufacturer_province_code'] = $data['defaultManufacturerProvinceCode'] ?? '';
		}

		if (empty($item['manufacturer_postal_code'])) {
			$item['manufacturer_postal_code'] = $data['defaultManufacturerPostalCode'] ?? '';
		}

		if (empty($item['manufacturer_country_code'])) {
			$item['manufacturer_country_code'] = $data['defaultManufacturerCountryCode'] ?? '';
		}

		if (empty($item['dimension_unit']) && isset($data['dimension_unit'])) {
			$item['dimension_unit'] = $data['dimension_unit'];
		}

		if (empty($item['weight_unit']) && isset($data['weight_unit'])) {
			$item['weight_unit'] = $data['weight_unit'];
		}

		return $item;
	}

	/**
	 * fills empty manufacturer internal and global ids, tariff and origin country from the product, using
	 * the variation's own value first and its parent's value second (the SKU is already set when the product is packed)
	 *
	 * @param array $item
	 * @return array
	 */
	private function addProductIdentifiers(array $item): array
	{
		$getterByKey = [
			'manufacturer_internal_id' => static function ($product): string {
				return (string)$product->get_meta(self::MANUFACTURER_INTERNAL_ID_META_KEY);
			},
			// WHY: get_global_unique_id() exists only since WooCommerce 9.2
			'manufacturer_global_id' => static function ($product): string {
				return method_exists($product, 'get_global_unique_id') ? (string)$product->get_global_unique_id() : '';
			},
			// WHY: the customs getters exist only since WooCommerce 11.3
			'tariff' => static function ($product): string {
				return method_exists($product, 'get_customs_commodity_code') ? (string)$product->get_customs_commodity_code() : '';
			},
			'origin_country' => static function ($product): string {
				return method_exists($product, 'get_customs_country_of_origin') ? (string)$product->get_customs_country_of_origin() : '';
			},
		];

		$productId = (int)($item['id'] ?? 0);
		if ($productId <= 0) {
			return $item;
		}

		$products = $this->getProductAndParent($productId);

		foreach ($getterByKey as $key => $getValue) {
			foreach ($products as $product) {
				if (!empty($item[$key])) {
					break;
				}

				$item[$key] = $getValue($product);
			}

			$item[$key] = $item[$key] ?? '';
		}

		return $this->addCustomsDescription($item, $products);
	}

	/**
	 * replaces the item name, which the carrier adapters send as the customs description, with the product's
	 * customs description (variation first, parent second), unless the name was typed on the order form
	 *
	 * @param array $item
	 * @param array $productAndParent the item's product (a variation or simple product), then its parent when it is a variation
	 * @return array
	 */
	private function addCustomsDescription(array $item, array $productAndParent): array
	{
		// WHY: a name that differs from the product's own name was typed by the merchant, so it wins
		if (empty($productAndParent) || (isset($item['name']) && $item['name'] !== $productAndParent[0]->get_name())) {
			return $item;
		}

		foreach ($productAndParent as $product) {
			// WHY: get_customs_description() exists only since WooCommerce 11.3
			$customsDescription = method_exists($product, 'get_customs_description') ? (string)$product->get_customs_description() : '';
			if ($customsDescription !== '') {
				$item['name'] = $customsDescription;
				break;
			}
		}

		return $item;
	}

	/**
	 * returns the product for a given id followed by its parent, when there is one
	 *
	 * @param int $productId
	 * @return array
	 */
	private function getProductAndParent(int $productId): array
	{
		$product = ($this->getProductById)($productId);
		if (!is_object($product)) {
			return [];
		}

		$parentProduct = $product->get_parent_id() > 0 ? ($this->getProductById)($product->get_parent_id()) : false;

		return is_object($parentProduct) ? [$product, $parentProduct] : [$product];
	}
}
