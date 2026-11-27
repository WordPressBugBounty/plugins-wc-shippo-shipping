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
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\ClientInterface;

class RequestExecutorFactory implements RequestExecutorFactoryInterface
{
	/**
	 * @var ClientInterface
	 */
	protected ClientInterface $client;

	/**
	 * @var LoggerInterface
	 */
	protected LoggerInterface $logger;

	/**
	 * @var RequestFactoryInterface
	 */
	protected RequestFactoryInterface $requestFactory;

	/**
	 * @var ResponseHandlerFactoryInterface
	 */
	protected ResponseHandlerFactoryInterface $responseHandlerFactory;

	/**
	 * @var ClassNameFinder
	 */
	protected ClassNameFinder $classNameFinder;

	/**
	 * returns an instance of an executor for a given endpoint
	 *
	 * @param ClientInterface $client
	 * @param LoggerInterface $logger
	 * @param RequestFactoryInterface $requestFactory
	 * @param ResponseHandlerFactoryInterface $responseHandlerFactory
	 * @param ClassNameFinder $classNameFinder
	 */
	public function __construct(
		ClientInterface $client,
		LoggerInterface $logger,
		RequestFactoryInterface $requestFactory,
		ResponseHandlerFactoryInterface $responseHandlerFactory,
		ClassNameFinder $classNameFinder
	) {
		$this->client = $client;
		$this->logger = $logger;
		$this->requestFactory = $requestFactory;
		$this->responseHandlerFactory = $responseHandlerFactory;
		$this->classNameFinder = $classNameFinder;
	}

	/**
	 * returns an instance of an executor for a given endpoint
	 *
	 * @return RequestExecutorInterface
	 */
	public function create(): RequestExecutorInterface
	{
		$requestExecutorClassName = $this->classNameFinder->find(
			'Http\\EndPoint\\RequestExecutor',
			RequestExecutor::class
		);

		$requestExecutor = new $requestExecutorClassName(
			$this->client,
			$this->logger,
			$this->requestFactory,
			$this->responseHandlerFactory
		);

		return $requestExecutor;
	}
}
