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

namespace OneTeamSoftware\UnitConverter;

interface UnitConverterInterface
{
	/**
	 * converts a given value to a requested unit from a given unit
	 *
	 * @param float $value
	 * @param string $toUnit
	 * @param string|null $fromUnit
	 * @return float
	 */
	public function convert(float $value, string $toUnit, ?string $fromUnit = null): float;
}
