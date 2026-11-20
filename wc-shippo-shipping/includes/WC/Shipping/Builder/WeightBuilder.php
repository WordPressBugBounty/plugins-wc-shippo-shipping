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

class WeightBuilder implements BuilderInterface
{
	private string $weightUnit;

	/**
	 * constructor
	 *
	 * @param string $weightUnit
	 */
	public function __construct(string $weightUnit)
	{
		$this->weightUnit = $weightUnit;
	}

	/**
	 * returns weight array
	 *
	 * @param array $data
	 * @return array
	 */
	public function build(array $data): array
	{
		if (empty($data['weight'])) {
			return [];
		}

		$weight = [];
		$weight['weight'] = $data['weight'] ?? 0.0;
		$weight['weight_unit'] = $data['weight_unit'] ?? $this->weightUnit;

		return $weight;
	}
}
