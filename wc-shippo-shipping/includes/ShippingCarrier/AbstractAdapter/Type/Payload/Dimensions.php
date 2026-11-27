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

class Dimensions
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
	 * returns length
	 *
	 * @return float
	 */
	public function getLength(): float
	{
		return $this->dictionary->getFloat('length');
	}

	/**
	 * returns width
	 *
	 * @return float
	 */
	public function getWidth(): float
	{
		return $this->dictionary->getFloat('width');
	}

	/**
	 * returns height
	 *
	 * @return float
	 */
	public function getHeight(): float
	{
		return $this->dictionary->getFloat('height');
	}

	/**
	 * returns dimension unit
	 *
	 * @return string
	 */
	public function getDimensionUnit(): string
	{
		return $this->dictionary->getString('dimension_unit');
	}
}
