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

use OneTeamSoftware\Parcel\Parcel;

class CombineParcels extends AbstractParcelsFilter
{
	/**
	 * combines given parcels
	 *
	 * @param array $parcels
	 * @return array
	 */
	public function filter(array $parcels): array
	{
		if (1 >= count($parcels)) {
			return $parcels;
		}

		$newParcel = [
			'combined' => true,
			'boxName' => 'Combined Parcel',
			'type' => '',
			'length' => 0,
			'width' => 0,
			'height' => 0,
			'weight' => 0,
			'value' => 0,
			'volume' => 0,
			'items' => [],
		];

		foreach ($parcels as $parcel) {
			if ($parcel instanceof Parcel) {
				$parcel = $parcel->toArray();
			}
			if (empty($newParcel['type'])) {
				$newParcel['type'] = $parcel['type'] ?? 'parcel';
			}


			if ($parcel['width'] + $parcel['length'] > $newParcel['width'] + $newParcel['length']) {
				$newParcel['width'] = $parcel['width'];
				$newParcel['length'] = $parcel['length'];
			}
			$newParcel['height'] += $parcel['height'];
			$newParcel['weight'] += $parcel['weight'];
			$newParcel['value'] += $parcel['value'];
			$newParcel['volume'] += $parcel['volume'];
			$newParcel['items'] = $this->mergeItems($newParcel['items'], $parcel['items']);
		}

		$this->logger->debug(__FILE__, __LINE__, 'new combined parcel: ' . print_r($newParcel, true));

		return [$newParcel];
	}

	/**
	 * merges two items
	 *
	 * @param array $items1
	 * @param array $items2
	 * @return array
	 */
	protected function mergeItems(array $items1, array $items2): array
	{
		foreach ($items2 as $itemId => $item) {
			if (isset($items1[$itemId])) {
				$items1[$itemId]['quantity'] += $item['quantity'];
			} else {
				$items1[$itemId] = $item;
			}
		}

		return $items1;
	}
}
