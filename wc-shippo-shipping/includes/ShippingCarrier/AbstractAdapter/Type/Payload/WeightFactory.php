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

class WeightFactory
{
	/**
	 * @var WeightArrayBuilder
	 */
	private WeightArrayBuilder $weightArrayBuilder;

	/**
	 * constructor
	 *
	 * @param WeightArrayBuilder $weightArrayBuilder
	 */
	public function __construct(WeightArrayBuilder $weightArrayBuilder)
	{
		$this->weightArrayBuilder = $weightArrayBuilder;
	}

	/**
	 * returns weight object
	 *
	 * @param DictionaryInterface $dictionary
	 * @return Weight
	 */
	public function create(DictionaryInterface $dictionary): Weight
	{
		$weightArray = $this->weightArrayBuilder->build($dictionary);

		return new Weight($dictionary->withArray($weightArray));
	}
}
