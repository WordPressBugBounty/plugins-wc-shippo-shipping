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

class MinPropertyValues extends AbstractPropertyValuesAdjustment
{
	/**
	 * filters property value
	 *
	 * @param float $currentValue
	 * @param float $filterValue
	 * @return float
	 */
	protected function filterPropertyValue(float $currentValue, float $filterValue): float
	{
		if ($currentValue < $filterValue) {
			$this->logger->debug(__FILE__, __LINE__, "Current value $currentValue is lower than $filterValue, so ajust it to be $filterValue");
			$currentValue = $filterValue;
		}

		return $currentValue;
	}
}
