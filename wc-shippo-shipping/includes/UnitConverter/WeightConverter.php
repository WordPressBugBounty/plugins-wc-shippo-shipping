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

class WeightConverter extends UnitConverter
{
	/**
	 * constructor
	 *
	 * @param string|null $defaultFromUnit
	 */
	public function __construct(?string $defaultFromUnit = null)
	{
		parent::__construct(
			// to kg
			[
				'g' => 0.001,
				'lbs' => 0.45359237,
				'oz' => 0.028349523125,
			],
			// from kg
			[
				'g' => 1000,
				'lbs' => 2.2046226218,
				'oz' => 35.27396195,
			],
			$defaultFromUnit
		);
	}
}
