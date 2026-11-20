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

namespace OneTeamSoftware\Parcel\Filter;

class FixItemsWeight extends AbstractParcelFilter
{
	/**
	 * fixes parcel items
	 *
	 * @param array $parcel
	 * @return array
	 */
	public function filter(array $parcel): array
	{
		if (empty($parcel['items']) || empty($parcel['weight'])) {
			return $parcel;
		}

		$items = &$parcel['items'];
		$avgWeightPerItem = round($parcel['weight'] / count($items), 2);

		foreach ($items as $idx => $item) {
			if (empty($item['weight']) && !empty($item['quantity'])) {
				$item['weight'] = $avgWeightPerItem / $item['quantity'];
				$items[$idx] = $item;
			}
		}

		$this->logger->debug(__FILE__, __LINE__, 'FixItemsWeight, items: ' . print_r($items, true));

		return $parcel;
	}
}
