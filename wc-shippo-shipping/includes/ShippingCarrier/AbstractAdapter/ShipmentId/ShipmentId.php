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

class ShipmentId
{
	/**
	 * @var StringBuilder
	 */
	protected StringBuilder $stringBuilder;

	/**
	 * @var array<mixed>
	 */
	protected array $values;

	/**
	 * constructor
	 *
	 * @param StringParser $stringParser
	 * @param StringBuilder $stringBuilder
	 * @param string $shipmentId
	 */
	public function __construct(StringParser $stringParser, StringBuilder $stringBuilder, string $shipmentId)
	{
		$this->stringBuilder = $stringBuilder;
		$this->values = $stringParser->parse($shipmentId);
	}

	/**
	 * returns a part of shipment id
	 *
	 * @param string $part
	 * @return string
	 */
	public function get(string $part): string
	{
		return $this->values[$part] ?? '';
	}

	/**
	 * returns shipment id as an array
	 *
	 * @return array
	 */
	public function toArray(): array
	{
		return $this->values;
	}

	/**
	 * return shipment id as a string
	 *
	 * @return string
	 */
	public function toString(): string
	{
		return $this->stringBuilder->build($this->toArray());
	}
}
