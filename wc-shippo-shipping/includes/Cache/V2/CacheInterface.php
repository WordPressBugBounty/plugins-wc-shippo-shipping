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

namespace OneTeamSoftware\Cache\V2;

use OneTeamSoftware\Cache\CacheInterface as CacheCacheInterface;

interface CacheInterface extends CacheCacheInterface
{
	/**
	 * sets whenever cache should be stored
	 *
	 * @param bool $storeCache
	 * @return void
	 */
	public function setStoreCache(bool $storeCache): void;
}
