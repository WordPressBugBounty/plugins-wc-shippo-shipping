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
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\CollectionInterface;
use OneTeamSoftware\UnitConverter\WeightConverter;

class WeightArrayBuilder
{
	/**
	 * @var CollectionInterface
	 */
	private CollectionInterface $weightUnits;

	/**
	 * @var WeightConverter
	 */
	private WeightConverter $weightConverter;

	/**
	 * constructor
	 *
	 * @param CollectionInterface $weightUnits
	 * @param WeightConverter $weightConverter
	 */
	public function __construct(
		CollectionInterface $weightUnits,
		WeightConverter $weightConverter
	) {
		$this->weightUnits = $weightUnits;
		$this->weightConverter = $weightConverter;
	}

	/**
	 * returns array with weight and weight_unit from a dictionary
	 *
	 * @param DictionaryInterface $dictionary
	 * @return array
	 */
	public function build(DictionaryInterface $dictionary): array
	{
		if (false === $dictionary->has('weight')) {
			return [];
		}

		$fromUnit = $dictionary->getString('weight_unit');
		// toUnit should be supported by a target system
		$toUnit = $this->weightUnits->getKey($fromUnit);
		$toUnit = empty($toUnit) ? $this->weightUnits->getDefaultKey() : $toUnit;

		$data = [];
		$data['weight'] = $this->weightConverter->convert($dictionary->getFloat('weight'), $toUnit, $fromUnit);

		if (false === empty($toUnit)) {
			$data['weight_unit'] = $this->weightUnits->getValue($toUnit);
		}

		return $data;
	}
}
