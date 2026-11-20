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
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\MessagesHandlerInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\ResponseHandlerInterface as HttpResponseHandlerInterface;

interface ResponseHandlerInterface extends HttpResponseHandlerInterface
{
	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param EndPointInterface $endPoint
	 * @param MessagesHandlerInterface $messagesHandler
	 */
	public function __construct(
		LoggerInterface $logger,
		EndPointInterface $endPoint,
		MessagesHandlerInterface $messagesHandler
	);
}
