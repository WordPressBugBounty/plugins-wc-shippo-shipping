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

class StringParser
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
	 * parses shipment id and returns an object
	 *
	 * @param string $shipmentId
	 * @return array
	 */
	public function parse(string $shipmentId): array
	{
		$shipmentIdSlices = $this->getShipmentIdSlices($shipmentId);

		$values = [];

		$idx = 0;
		foreach ($this->parts as $part) {
			$values[$part] = $shipmentIdSlices[$idx] ?? '';
			++$idx;
		}

		return $values;
	}

	/**
	 * returns shipment id sliced into pieces
	 *
	 * @param string $shipmentId
	 * @return array
	 */
	protected function getShipmentIdSlices(string $shipmentId): array
	{
		return explode(':', $shipmentId);
	}
}
