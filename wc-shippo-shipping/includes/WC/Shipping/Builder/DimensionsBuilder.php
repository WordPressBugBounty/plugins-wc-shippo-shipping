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

class DimensionsBuilder implements BuilderInterface
{
	private string $dimensionUnit;

	/**
	 * constructor
	 *
	 * @param string $dimensionUnit
	 */
	public function __construct(string $dimensionUnit)
	{
		$this->dimensionUnit = $dimensionUnit;
	}

	/**
	 * returns dimensions array
	 *
	 * @param array $data
	 * @return array
	 */
	public function build(array $data): array
	{
		if (empty($data['length']) && empty($data['width']) && empty($data['height'])) {
			return [];
		}

		$dimensions = [];
		$dimensions['length'] = $data['length'] ?? 0.0;
		$dimensions['width'] = $data['width'] ?? 0.0;
		$dimensions['height'] = $data['height'] ?? 0.0;
		$dimensions['dimension_unit'] = $data['dimension_unit'] ?? $this->dimensionUnit;

		return $dimensions;
	}
}
