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

class Collection implements CollectionInterface
{
	/**
	 * @var array<mixed>
	 */
	protected array $values;

	/**
	 * @var array<mixed>
	 */
	protected array $lowercaseKeyMap;

	/**
	 * constructor
	 *
	 * @param array $values
	 */
	public function __construct(array $values)
	{
		$this->values = $values;
		$this->lowercaseKeyMap = [];

		// create lowercase key map
		foreach (array_keys($values) as $key) {
			$lowercaseKey = $key;
			if (is_string($key)) {
				$lowercaseKey = strtolower($key);
			}

			$this->lowercaseKeyMap[$lowercaseKey] = $key;
		}
	}

	/**
	 * returns size of a collection
	 *
	 * @return integer
	 */
	public function size(): int
	{
		return count($this->values);
	}

	/**
	 * returns collection as an array
	 *
	 * @return array
	 */
	public function toArray(): array
	{
		return $this->values;
	}

	/**
	 * returns key for a given value
	 *
	 * @param string $value
	 * @return string
	 */
	public function getKey(string $value): string
	{
		if (isset($this->values[$value])) {
			return $value;
		}

		$key = array_search($value, $this->values, true);

		return $key ? $key : '';
	}

	/**
	 * returns value for a given key
	 *
	 * @param string $key
	 * @return string
	 */
	public function getValue(string $key): string
	{
		$lowercaseKey = strtolower($key);

		$foundKey = $this->lowercaseKeyMap[$lowercaseKey] ?? null;
		if (isset($foundKey)) {
			return $this->values[$foundKey];
		}

		return '';
	}

	/**
	 * returns true when given key exists
	 *
	 * @param string $key
	 * @return boolean
	 */
	public function has(string $key): bool
	{
		$lowercaseKey = strtolower($key);

		return isset($this->lowercaseKeyMap[$lowercaseKey]) || in_array($key, $this->values, true);
	}

	/**
	 * returns default key (first key) of a collection
	 *
	 * @return string
	 */
	public function getDefaultKey(): string
	{
		if (empty($this->values)) {
			return '';
		}

		return current(array_keys($this->values));
	}

	/**
	 * returns default key (first key) of a collection
	 *
	 * @return string
	 */
	public function getDefaultValue(): string
	{
		if (empty($this->values)) {
			return '';
		}

		return $this->values[$this->getDefaultKey()] ?? '';
	}
}
