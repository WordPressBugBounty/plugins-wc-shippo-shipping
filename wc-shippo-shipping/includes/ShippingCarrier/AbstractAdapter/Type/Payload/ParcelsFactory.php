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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload;

use DmitryRechkin\Collections\Dictionary\DictionaryInterface;

class ParcelsFactory
{
	/**
	 * @var ParcelFactory
	 */
	private ParcelFactory $parcelFactory;

	/**
	 * constructor
	 *
	 * @param ParcelFactory $parcelFactory
	 */
	public function __construct(ParcelFactory $parcelFactory)
	{
		$this->parcelFactory = $parcelFactory;
	}

	/**
	 * creates a list of parcels from a given dictionary
	 *
	 * @param DictionaryInterface $dictionary
	 * @return array<Parcel>
	 */
	public function create(DictionaryInterface $dictionary): array
	{
		$parcels = [];

		$inParcels = $dictionary->toArray();
		foreach ($inParcels as $inParcel) {
			if (is_array($inParcel)) {
				$parcels[] = $this->parcelFactory->create($dictionary->withArray($inParcel));
			}
		}

		return $parcels;
	}
}
