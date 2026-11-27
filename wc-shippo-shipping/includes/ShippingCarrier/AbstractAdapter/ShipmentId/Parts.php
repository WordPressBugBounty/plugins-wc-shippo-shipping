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

use Iterator;

class Parts implements Iterator
{
	/**
	 * @var integer
	 */
	protected int $index;

	/**
	 * @var array<mixed>
	 */
	protected array $parts;

	/**
	 * constructor
	 *
	 * @param array $parts
	 */
	public function __construct(array $parts)
	{
		$this->index = 0;
		$this->parts = array_values($parts);
	}

	/**
	 * returns current part
	 *
	 * @return string
	 */
	public function current(): string
	{
		return $this->parts[$this->index] ?? null;
	}

	/**
	 * returns current key
	 *
	 * @return integer
	 */
	public function key(): int
	{
		return $this->index;
	}

	/**
	 * interates to next condition
	 *
	 * @return void
	 */
	public function next(): void
	{
		$this->index++;
	}

	/**
	 * rewinds collection
	 *
	 * @return void
	 */
	public function rewind(): void
	{
		$this->index = 0;
	}

	/**
	 * returns true when position is valid
	 *
	 * @return boolean
	 */
	public function valid(): bool
	{
		return isset($this->parts[$this->index]);
	}
}
