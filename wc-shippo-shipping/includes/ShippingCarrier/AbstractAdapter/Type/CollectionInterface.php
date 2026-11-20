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

interface CollectionInterface
{
	/**
	 * returns size of a collection
	 *
	 * @return integer
	 */
	public function size(): int;

	/**
	 * returns collection as an array
	 *
	 * @return array
	 */
	public function toArray(): array;

	/**
	 * returns key for a given value
	 *
	 * @param string $value
	 * @return string
	 */
	public function getKey(string $value): string;

	/**
	 * returns value for a given key
	 *
	 * @param string $key
	 * @return string
	 */
	public function getValue(string $key): string;

	/**
	 * returns true when given key exists
	 *
	 * @param string $key
	 * @return boolean
	 */
	public function has(string $key): bool;

	/**
	 * returns default key (first key) of a collection
	 *
	 * @return string
	 */
	public function getDefaultKey(): string;

	/**
	 * returns default value (first value) of a collection
	 *
	 * @return string
	 */
	public function getDefaultValue(): string;
}
