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
use OneTeamSoftware\UnitConverter\DimensionConverter;

class DimensionsArrayBuilder
{
	/**
	 * @var CollectionInterface
	 */
	private CollectionInterface $dimensionUnits;

	/**
	 * @var DimensionConverter
	 */
	private DimensionConverter $dimensionConverter;

	/**
	 * constructor
	 *
	 * @param CollectionInterface $dimensionUnits
	 * @param DimensionConverter $dimensionConverter
	 */
	public function __construct(
		CollectionInterface $dimensionUnits,
		DimensionConverter $dimensionConverter
	) {
		$this->dimensionUnits = $dimensionUnits;
		$this->dimensionConverter = $dimensionConverter;
	}

	/**
	 * returns array with dimensions and dimension_unit from a dictionary
	 *
	 * @param DictionaryInterface $dictionary
	 * @return array
	 */
	public function build(DictionaryInterface $dictionary): array
	{
		$fromUnit = $dictionary->getString('dimension_unit');
		// toUnit should be supported by a target system
		$toUnit = $this->dimensionUnits->getKey($fromUnit);
		$toUnit = empty($toUnit) ? $this->dimensionUnits->getDefaultKey() : $toUnit;

		$data = [];
		foreach (['length', 'width', 'height'] as $key) {
			if ($dictionary->has($key)) {
				$data[$key] = $this->dimensionConverter->convert($dictionary->getFloat($key), $toUnit, $fromUnit);
			}
		}

		if (false === empty($data) && false === empty($toUnit)) {
			$data['dimension_unit'] = $this->dimensionUnits->getValue($toUnit);
		}

		return $data;
	}
}
