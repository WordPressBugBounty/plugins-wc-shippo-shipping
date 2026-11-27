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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint;

use OneTeamSoftware\ClassNameFinder\ClassNameFinder;

class MessagesHandlerFactory
{
	/**
	 * @var ClassNameFinder
	 */
	private ClassNameFinder $classNameFinder;

	/**
	 * constructor
	 *
	 * @param ClassNameFinder $classNameFinder
	 */
	public function __construct(ClassNameFinder $classNameFinder)
	{
		$this->classNameFinder = $classNameFinder;
	}

	/**
	 * returns an instance of message handler
	 *
	 * @return MessagesHandlerInterface
	 */
	public function create(): MessagesHandlerInterface
	{
		$messagesHandlerClassName = $this->classNameFinder->find('EndPoint\\MessagesHandler', MessagesHandler::class);
		$messagesHandler = new $messagesHandlerClassName();

		return $messagesHandler;
	}
}
