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

class ItemsAlterer
{
	private ItemAlterer $itemAlterer;

	/**
	 * constructor
	 *
	 * @param ItemAlterer $itemAlterer
	 */
	public function __construct(ItemAlterer $itemAlterer)
	{
		$this->itemAlterer = $itemAlterer;
	}

	/**
	 * alters every items
	 *
	 * @param array $items
	 * @param array $data
	 * @return array
	 */
	public function alter(array $items, array $data): array
	{
		foreach ($items as $key => $item) {
			$items[$key] = $this->itemAlterer->alter($item, $data);
		}

		return $items;
	}
}
