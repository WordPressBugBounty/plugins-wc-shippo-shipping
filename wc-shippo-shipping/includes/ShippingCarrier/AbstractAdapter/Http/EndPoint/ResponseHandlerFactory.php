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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint;

use OneTeamSoftware\ClassNameFinder\ClassNameFinder;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\MessagesHandlerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\ResponseHandlerInterface;

class ResponseHandlerFactory implements ResponseHandlerFactoryInterface
{
	/**
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * @var MessagesHandlerInterface
	 */
	private MessagesHandlerInterface $messagesHandler;

	/**
	 * @var ClassNameFinder
	 */
	private ClassNameFinder $classNameFinder;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param MessagesHandlerInterface $messagesHandler
	 * @param ClassNameFinder $classNameFinder
	 */
	public function __construct(
		LoggerInterface $logger,
		MessagesHandlerInterface $messagesHandler,
		ClassNameFinder $classNameFinder
	) {
		$this->logger = $logger;
		$this->messagesHandler = $messagesHandler;
		$this->classNameFinder = $classNameFinder;
	}

	/**
	 * returns an instance of a response handler
	 *
	 * @param EndPointInterface $endPoint
	 * @return ResponseHandlerInterface
	 */
	public function create(EndPointInterface $endPoint): ResponseHandlerInterface
	{
		$responseHandlerClassName = $this->classNameFinder->find(
			'Http\\EndPoint\\ResponseHandler',
			ResponseHandler::class
		);

		$responseHandler = new $responseHandlerClassName($this->logger, $endPoint, $this->messagesHandler);

		return $responseHandler;
	}
}
