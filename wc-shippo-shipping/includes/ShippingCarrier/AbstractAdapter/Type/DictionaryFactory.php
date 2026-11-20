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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type;

use DmitryRechkin\Collections\Dictionary\Dictionary;
use DmitryRechkin\Collections\Dictionary\DictionaryInterface;
use DmitryRechkin\Collections\Dictionary\KeyVariationsBuilder\CamelCaseKeyVariationsBuilder;
use DmitryRechkin\Collections\Dictionary\KeyVariationsBuilder\KeyVariationsBuilders;
use DmitryRechkin\Collections\Dictionary\KeyVariationsBuilder\SnakeCaseKeyVariationsBuilder;

class DictionaryFactory
{
	/**
	 * creates dictionary for a given array
	 *
	 * @param array $values
	 * @return DictionaryInterface
	 */
	public function create(array $values): DictionaryInterface
	{
		$keyVariationsBuilder = new KeyVariationsBuilders();
		$keyVariationsBuilder->add(new SnakeCaseKeyVariationsBuilder());
		$keyVariationsBuilder->add(new CamelCaseKeyVariationsBuilder());

		return new Dictionary($values, $keyVariationsBuilder);
	}
}
