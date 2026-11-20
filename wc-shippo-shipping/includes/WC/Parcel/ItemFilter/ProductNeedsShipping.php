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

namespace OneTeamSoftware\WC\Parcel\ItemFilter;

use WC_Product;

class ProductNeedsShipping implements ItemFilterInterface
{
	/**
	 * returns true when item is a shippable product
	 *
	 * @param array $item
	 * @return array
	 */
	public function canUse(array &$item): bool
	{
		$product = $item['data'] ?? null;
		if ($product instanceof WC_Product && $product->needs_shipping()) {
			return true;
		}

		return false;
	}
}
