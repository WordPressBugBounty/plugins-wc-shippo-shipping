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

namespace OneTeamSoftware\Cache;

class KeyGenerator implements KeyGeneratorInterface
{
	/**
	 * @var string
	 */
	protected string $suffix;

	/**
	 * constructor
	 *
	 * @param string $suffix
	 */
	public function __construct(string $suffix = '')
	{
		$this->suffix = $suffix;
	}

	/**
	 * returns a key for a given value
	 *
	 * @param mixed $value
	 * @return string
	 */
	public function getKey($value): string
	{
		$jsonData = json_encode($value);
		$key = md5($jsonData);
		$key .= $this->suffix;

		return $key;
	}
}
