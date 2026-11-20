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

interface CacheInterface extends Storage\StorageInterface
{
	/**
	 * sets whenever cache should be used
	 *
	 * @param bool $useCache
	 * @return void
	 */
	public function setUseCache(bool $useCache): void;

	/**
	 * sets default cache expiration time
	 *
	 * @param int $defaultExpiresAfter
	 * @return void
	 */
	public function setDefaultExpiresAfter(int $defaultExpiresAfter): void;

	/**
	 * returns true when cache has a value for a given key
	 *
	 * @param string $key
	 * @return true
	 */
	public function has(string $key): bool;
}
