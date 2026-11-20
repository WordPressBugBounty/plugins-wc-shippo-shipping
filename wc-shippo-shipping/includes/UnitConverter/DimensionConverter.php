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

class DimensionConverter extends UnitConverter
{
	/**
	 * constructor
	 *
	 * @param string|null $defaultFromUnit
	 */
	public function __construct(?string $defaultFromUnit = null)
	{
		parent::__construct(
			// to cm
			[
				'in' => 2.54,
				'm' => 100,
				'mm' => 0.1,
				'yd' => 91.44,
			],
			// from cm
			[
				'in' => 0.3937,
				'm' => 0.01,
				'mm' => 10,
				'yd' => 0.010936133,
			],
			$defaultFromUnit
		);
	}
}
