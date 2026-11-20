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

namespace OneTeamSoftware\Parcel;

interface FitterInterface
{
	/**
	 * checks if a given box can fit parcel contents
	 *
	 * @param Box $box
	 * @param Parcel $parcel
	 * @return boolean
	 */
	public function canBoxFit(Box &$box, Parcel &$parcel): bool;

	/**
	 * checks if item with a given quantity can fit into a given parcel
	 *
	 * @param Item $item
	 * @param int $quantity
	 * @param Parcel $parcel
	 * @return boolean
	 */
	public function canItemFit(Item &$item, int $quantity, Parcel &$parcel): bool;
}
