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

namespace OneTeamSoftware\LazyClassProxy;

class LazyClassProxy
{
	/**
	 * @var string
	 */
	protected $className;

	/**
	 * @var mixed
	 */
	protected $instance;

	/**
	 * constructor
	 *
	 * @param string $className
	 * @param mixed $instance
	 */
	public function __construct(string $className, $instance = null)
	{
		$this->className = $className;
		$this->instance = $instance;
	}

	/**
	 * returns instance to an internal object
	 *
	 * @return mixed
	 */
	public function getInstance()
	{
		if (!is_object($this->instance)) {
			$this->instance = $this->createInstance();
		}

		return $this->instance;
	}

	/**
	 * ability to call any method of an underlying object
	 *
	 * @param string $methodName
	 * @param array $arguments
	 * @return mixed
	 */
	public function __call(string $methodName, array $arguments)
	{
		$value = null;
		$instance = $this->getInstance();
		if (is_object($instance) && method_exists($instance, $methodName)) {
			$value = call_user_func_array(array($instance, $methodName), $arguments);
		}

		return $value;
	}

	/**
	 * returns property of an underlying object
	 *
	 * @param string $name
	 * @return mixed
	 */
	public function __get(string $name)
	{
		$value = null;
		$instance = $this->getInstance();
		if (is_object($instance)) {
			$value = $instance->$name;
		}

		return $value;
	}

	/**
	 * sets property an an underlying object to a given value
	 *
	 * @param string $name
	 * @param mixed $value
	 * @return void
	 */
	public function __set(string $name, $value): void
	{
		$instance = $this->getInstance();
		if (is_object($instance)) {
			$instance->$name = $value;
		}
	}

	/**
	 * returns true when property is set in an underlying object
	 *
	 * @param string $name
	 * @return true
	 */
	public function __isset(string $name): bool
	{
		$instance = $this->getInstance();
		return is_object($instance) && isset($instance->$name);
	}

	/**
	 * unsets property of an underlying object
	 *
	 * @param string $name
	 * @return void
	 */
	public function __unset(string $name): void
	{
		$instance = $this->getInstance();
		if (is_object($instance) && isset($instance->$name)) {
			unset($instance->$name);
		}
	}

	/**
	 * creates instance of a given class
	 *
	 * @return mixed
	 */
	protected function createInstance()
	{
		$instance = null;
		if (class_exists($this->className)) {
			$className = $this->className;
			$instance = new $className();
		}

		return $instance;
	}
}
