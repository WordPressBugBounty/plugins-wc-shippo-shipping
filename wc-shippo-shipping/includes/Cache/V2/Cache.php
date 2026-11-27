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

use OneTeamSoftware\Cache\Storage\StorageInterface;

class Cache implements CacheInterface
{
	/**
	 * @var StorageInterface
	 */
	private StorageInterface $storage;

	/**
	 * @var bool
	 */
	private bool $storeCache;

	/**
	 * @var bool
	 */
	private bool $useCache;

	/**
	 * @var int
	 */
	private int $defaultExpiresAfter;

	/**
	 * constructor
	 *
	 * @param StorageInterface $storage
	 * @param int $defaultExpiresAfter
	 */
	public function __construct(StorageInterface $storage, int $defaultExpiresAfter = 0)
	{
		$this->storage = $storage;
		$this->storeCache = true;
		$this->useCache = true;
		$this->defaultExpiresAfter = $defaultExpiresAfter;
	}

	/**
	 * sets whenever cache should be stored
	 *
	 * @param bool $storeCache
	 * @return void
	 */
	public function setStoreCache(bool $storeCache): void
	{
		$this->storeCache = $storeCache;
	}

	/**
	 * sets whenever cache should be used
	 *
	 * @param bool $useCache
	 * @return void
	 */
	public function setUseCache(bool $useCache): void
	{
		$this->useCache = $useCache;
	}

	/**
	 * sets default cache expiration time
	 *
	 * @param int $defaultExpiresAfter
	 * @return void
	 */
	public function setDefaultExpiresAfter(int $defaultExpiresAfter): void
	{
		$this->defaultExpiresAfter = $defaultExpiresAfter;
	}

	/**
	 * deletes an entry with a given key
	 *
	 * @param string $key
	 * @return boolean
	 */
	public function delete(string $key): bool
	{
		return $this->storage->delete($key);
	}

	/**
	 * returns true when cache has a value for a given key
	 *
	 * @param string $key
	 * @return bool
	 */
	public function has(string $key): bool
	{
		return null !== $this->get($key);
	}

	/**
	 * returns a value stored for a given key
	 *
	 * @param string $key
	 * @return mixed
	 */
	public function get(string $key)
	{
		if ($this->useCache) {
			return $this->storage->get($key);
		}

		return null;
	}

	/**
	 * sets a value for a given key for certain period of time
	 *
	 * @param string $key
	 * @param mixed $value
	 * @param int $expiresAfter (seconds)
	 * @return boolean
	 */
	public function set(string $key, $value, int $expiresAfter = -1): bool
	{
		if (!$this->storeCache) {
			return true;
		}

		if ($expiresAfter < 0) {
			$expiresAfter = $this->defaultExpiresAfter;
		}

		return $this->storage->set($key, $value, $expiresAfter);
	}
}
