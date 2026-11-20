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

namespace OneTeamSoftware\WC\Parcel;

use DmitryRechkin\NumberParser\NumberParser;
use OneTeamSoftware\Parcel\Item;
use WC_Product;

class ProductToItem
{
	/**
	 * @var NumberParser
	 */
	private $numberParser;

	/**
	 * constructor
	 */
	public function __construct()
	{
		$this->numberParser = new NumberParser();
	}

	/**
	 * returns parcel item from a given product
	 *
	 * @param WC_Product $product
	 * @return Item
	 */
	public function getItem(WC_Product &$product): Item
	{
		// we try to fallback to meta values, because some evil plugins can overwrite this info and we need it
		$productId = $product->get_id();

		$item = [];
		$item['id'] = $productId;
		$item['productType'] = $product->get_type();
		$item['name'] = $product->get_name();
		$item['sku'] = $product->get_sku();
		$item['value'] = $this->numberParser->parseFloat($product->get_price());
		$item['length'] = $this->numberParser->parseFloat($product->get_length());
		$item['width'] = $this->numberParser->parseFloat($product->get_width());
		$item['height'] = $this->numberParser->parseFloat($product->get_height());
		$item['weight'] = $this->numberParser->parseFloat($product->get_weight());
		$item['volume'] = $this->getVolume($item);
		$item['quantity'] = 1;

		return new Item($item);
	}

	/**
	 * returns volume of an item
	 *
	 * @param array $item
	 * @return float
	 */
	protected function getVolume(array $item): float
	{
		return $item['width'] * $item['height'] * $item['length'];
	}
}
