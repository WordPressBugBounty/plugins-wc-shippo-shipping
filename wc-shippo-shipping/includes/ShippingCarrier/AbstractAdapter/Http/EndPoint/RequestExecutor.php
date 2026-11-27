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

use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\Promise;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\ClientInterface;

class RequestExecutor implements RequestExecutorInterface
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
	 * constructor
	 *
	 * @param ClientInterface $client
	 * @param LoggerInterface $logger
	 * @param RequestFactoryInterface $requestFactory
	 * @param ResponseHandlerFactoryInterface $responseHandlerFactory
	 */
	public function __construct(
		ClientInterface $client,
		LoggerInterface $logger,
		RequestFactoryInterface $requestFactory,
		ResponseHandlerFactoryInterface $responseHandlerFactory
	) {
		$this->client = $client;
		$this->logger = $logger;
		$this->requestFactory = $requestFactory;
		$this->responseHandlerFactory = $responseHandlerFactory;
	}

	/**
	 * returns client that is used
	 *
	 * @return ClientInterface
	 */
	public function getClient(): ClientInterface
	{
		return $this->client;
	}

	/**
	 * executes endpoint
	 *
	 * @param EndPointInterface $endPoint
	 * @return PromiseInterface
	 */
	public function execute(EndPointInterface $endPoint): PromiseInterface
	{
		// @codingStandardsIgnoreLine
		$this->logger->debug(__FILE__, __LINE__, 'execute, canUse: %s, route: %s, method: %s', ($endPoint->canUse() ? 'yes' : 'no'), $endPoint->getRoute(), $endPoint->getMethod());

		if (false === $endPoint->canUse()) {
			$this->logger->error(__FILE__, __LINE__, 'EndPoint can not be used');

			return $this->getEmptyPromise();
		}

		$request = $this->requestFactory->create($endPoint);
		if (null === $request) {
			$this->logger->error(__FILE__, __LINE__, 'Implementation of Request has not been found');

			return $this->getEmptyPromise();
		}

		$responseHandler = $this->responseHandlerFactory->create($endPoint);

		return $this->client->sendAsync($request, $responseHandler);
	}

	/**
	 * returns empty promise
	 *
	 * @return PromiseInterface
	 */
	protected function getEmptyPromise(): PromiseInterface
	{
		$this->logger->error(__FILE__, __LINE__, 'getEmptyPromise');

		$promise = new Promise();
		$promise->resolve([]);

		return $promise;
	}
}
