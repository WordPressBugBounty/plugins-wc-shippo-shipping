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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\Executor;

use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;

class Executor extends AbstractExecutor
{
	/**
	 * execute request to the endpoint
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function execute(array $data): PromiseInterface
	{
		$this->logger->debug(__FILE__, __LINE__, 'execute, data: %s', print_r($data, true));

		$endPoint = $this->endPointFactory->create($this->endPointName, $this->payloadFactory->create($data));

		return $this->requestExecutor->execute($endPoint);
	}
}
