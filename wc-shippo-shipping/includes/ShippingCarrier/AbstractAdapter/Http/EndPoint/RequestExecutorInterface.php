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
use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\ClientInterface;

interface RequestExecutorInterface
{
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
	);

	/**
	 * returns client that is used
	 *
	 * @return ClientInterface
	 */
	public function getClient(): ClientInterface;

	/**
	 * executes endpoint
	 *
	 * @param EndPointInterface $endPoint
	 * @return PromiseInterface
	 */
	public function execute(EndPointInterface $endPoint): PromiseInterface;
}
