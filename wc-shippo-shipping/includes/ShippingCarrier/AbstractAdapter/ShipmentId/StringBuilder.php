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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\ShipmentId;

class StringBuilder
{
	/**
	 * @var Parts $parts
	 */
	protected Parts $parts;

	/**
	 * constructor
	 *
	 * @param Parts $parts
	 */
	public function __construct(Parts $parts)
	{
		$this->parts = $parts;
	}

	/**
	 * builds a string from a given shipment id
	 *
	 * @param array $values
	 * @return string
	 */
	public function build(array $values): string
	{
		$value = '';
		$numberOfPartsAdded = 0;
		foreach ($this->parts as $part) {
			if ($numberOfPartsAdded > 0) {
				$value .= ':';
			}
			$value .= $values[$part] ?? '';
			$numberOfPartsAdded++;
		}

		return $value;
	}
}
