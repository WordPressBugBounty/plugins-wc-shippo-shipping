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

use OneTeamSoftware\Packages\GuzzleHttp\Promise\Promise;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;

class GetRatesExecutor extends ExecutorPerCarrier
{
	/**
	 * execute request to the endpoint
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function execute(array $data): PromiseInterface
	{
		$promise = parent::execute($data);
		$promise = $this->addRatesSorting($promise);

		return $promise;
	}

	/**
	 * adds rates sorting to a given promise
	 *
	 * @param PromiseInterface $promise
	 * @return PromiseInterface
	 */
	private function addRatesSorting(PromiseInterface $promise): PromiseInterface
	{
		$promise = $promise->then(
			function (array $response) {
				if (false === empty($response['shipment']['rates']) && is_array($response['shipment']['rates'])) {
					uasort($response['shipment']['rates'], function ($rate1, $rate2) {
						return $rate1['cost'] > $rate2['cost'] ? 1 : -1;
					});
				}

				$promise = new Promise();
				$promise->resolve($response);

				return $promise;
			}
		);

		return $promise;
	}
}
