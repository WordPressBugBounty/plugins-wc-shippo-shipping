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

namespace OneTeamSoftware\AutoLoader;

if (false === class_exists(__NAMESPACE__ . '\\AutoLoader')) :

	class AutoLoader
	{
		/**
		 * @var string
		 */
		protected $namespace;

		/**
		 * @var string
		 */
		protected $includePath;

		/**
		 * constructor
		 *
		 * @param string $includePath
		 * @param string $namespace
		 */
		public function __construct(string $includePath, string $namespace)
		{
			$this->namespace = trim($namespace, '\\') . '\\';
			$this->includePath = $includePath;
		}

		/**
		 * autoloads a given class
		 *
		 * @param string $class
		 * @return void
		 */
		public function autoload(string $class): void
		{
			if (strpos($class, $this->namespace) === 0) {
				$filePath = $this->includePath . '/' .
				str_replace('\\', '/', substr($class, strlen($this->namespace))) . '.php';

				if (file_exists($filePath)) {
					include_once($filePath);
				}
			}
		}

		/**
		 * Registers this autoloader with PHP's SPL autoload stack.
		 *
		 * The optional $prepend flag controls placement in the autoload queue.
		 * When false (default), the autoloader is appended — meaning earlier-
		 * registered autoloaders are tried first. When true, this autoloader
		 * is prepended to the front of the queue and tried before any
		 * autoloaders registered later by other code.
		 *
		 * Prepending is useful when a plugin ships a more complete copy of a
		 * shared namespace's classes than another plugin that may also be
		 * installed: by prepending, the calling plugin guarantees its own
		 * class versions win regardless of which plugin loads first.
		 *
		 * @param bool $prepend Whether to prepend to the autoload queue (true)
		 *                     or append (false, default).
		 * @return void
		 */
		public function register(bool $prepend = false): void
		{
			spl_autoload_register([$this, 'autoload'], true, $prepend);
		}
	}

endif;
