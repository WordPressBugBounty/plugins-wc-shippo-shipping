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

class Weight
{
	/**
	 * @var DictionaryInterface
	 */
	private DictionaryInterface $dictionary;

	/**
	 * constructor
	 *
	 * @param DictionaryInterface $dictionary
	 */
	public function __construct(DictionaryInterface $dictionary)
	{
		$this->dictionary = $dictionary;
	}

	/**
	 * returns item weight
	 *
	 * @return float
	 */
	public function getWeight(): float
	{
		return $this->dictionary->getFloat('weight');
	}

	/**
	 * returns weight unit
	 *
	 * @return string
	 */
	public function getWeightUnit(): string
	{
		return $this->dictionary->getString('weight_unit');
	}
}
