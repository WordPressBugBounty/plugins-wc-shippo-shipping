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

class ItemFactory
{
	/**
	 * @var DimensionsFactory
	 */
	private DimensionsFactory $dimensionsFactory;

	/**
	 * @var WeightFactory
	 */
	private WeightFactory $weightFactory;

	/**
	 * constructor
	 *
	 * @param DimensionsFactory $dimensionsFactory
	 * @param WeightFactory $weightFactory
	 */
	public function __construct(
		DimensionsFactory $dimensionsFactory,
		WeightFactory $weightFactory
	) {
		$this->dimensionsFactory = $dimensionsFactory;
		$this->weightFactory = $weightFactory;
	}

	/**
	 * returns parcel item
	 *
	 * @param DictionaryInterface $dictionary
	 * @return Item
	 */
	public function create(DictionaryInterface $dictionary): Item
	{
		$dictionary = clone $dictionary;

		$dimensions = $this->dimensionsFactory->create($dictionary->getDictionary('dimensions'));
		$dictionary->set('dimensions', $dimensions);

		$weight = $this->weightFactory->create($dictionary->getDictionary('weight'));
		$dictionary->set('weight', $weight);

		return new Item($dictionary);
	}
}
