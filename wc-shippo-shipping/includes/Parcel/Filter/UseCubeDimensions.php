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

class UseCubeDimensions extends AbstractParcelFilter
{
	/**
	 * returns cube parcel
	 *
	 * @param array $parcel
	 * @return array
	 */
	public function filter(array $parcel): array
	{
		if (empty($parcel['combined'])) {
			return $parcel;
		}

		$volume = $parcel['volume'] ?? $this->getVolume($parcel);

		$cubeSideLength = round(pow($volume, 1 / 3), 2);
		$parcel['length'] = $cubeSideLength;
		$parcel['width'] = $cubeSideLength;
		$parcel['height'] = $cubeSideLength;

		$this->logger->debug(__FILE__, __LINE__, 'cube parcel: ' . print_r($parcel, true));

		return $parcel;
	}
}
