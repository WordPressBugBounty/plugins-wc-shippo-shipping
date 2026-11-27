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

namespace OneTeamSoftware\ClassNameFinder;

class ClassNameFinder
{
	/**
	 * @var array<mixed>
	 */
	private array $baseClassPaths = [];

	/**
	 * constructor
	 *
	 * @param array $baseClassPaths
	 */
	public function __construct(array $baseClassPaths)
	{
		foreach ($baseClassPaths as $baseClassPath) {
			$this->baseClassPaths[] = rtrim($baseClassPath, '\\');
		}
	}

	/**
	 * return full class name for a given adapter
	 *
	 * @param string $name
	 * @param string $default
	 * @return string
	 */
	public function find(string $name, string $default = ''): string
	{
		$className = '';

		foreach ($this->baseClassPaths as $baseClassPath) {
			$className = $this->getClassNameFor($name, $baseClassPath);
			if (false === empty($className)) {
				break;
			}
		}

		if (empty($className)) {
			$className = $default;
		}

		return $className;
	}

	/**
	 * returns class name prefix for a given adapter
	 *
	 * @param string $name
	 * @param string $baseClassPath
	 * @return string
	 */
	private function getClassNameFor(string $name, string $baseClassPath): string
	{
		$className = $baseClassPath . '\\' . $name;
		if (false === class_exists($className)) {
			$className = '';
		}

		return $className;
	}
}
