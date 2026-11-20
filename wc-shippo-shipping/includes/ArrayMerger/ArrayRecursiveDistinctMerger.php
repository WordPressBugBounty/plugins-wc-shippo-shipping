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

namespace OneTeamSoftware\ArrayMerger;

class ArrayRecursiveDistinctMerger implements ArrayMergerInterface
{
	/**
	 * merges two arrays
	 *
	 * @param array $array1
	 * @param array $array2
	 * @return array
	 */
	public function merge(array &$array1, array &$array2): array
	{
		$merged = $array1;

		foreach ($array2 as $key => &$value) {
			if (is_int($key)) {
				$merged[] = $value;
			} elseif (is_array($value) && isset($merged[$key]) && is_array($merged[$key])) {
				$merged[$key] = $this->merge($merged[$key], $value);
			} else {
				$merged[$key] = $value;
			}
		}

		return $merged;
	}
}
