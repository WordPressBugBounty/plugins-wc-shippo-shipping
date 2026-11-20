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

use OneTeamSoftware\ArrayMerger\ArrayRecursiveDistinctMerger;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\Utils;

class ResponsesMerger
{
	/**
	 * @var LoggerInterface
	 */
	protected $logger;

	/**
	 * @var ArrayRecursiveDistinctMerger
	 */
	protected $arrayMerger;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 */
	public function __construct(LoggerInterface $logger)
	{
		$this->logger = $logger;
		$this->arrayMerger = new ArrayRecursiveDistinctMerger();
	}

	/**
	 * creates a single promise for the multiple promises
	 *
	 * @param array $promises
	 * @return PromiseInterface
	 */
	public function merge(array $promises): PromiseInterface
	{
		$promise = Utils::all($promises);
		$promise = $promise->then(
			function (array $responses) {
				$newResponse = [];
				foreach ($responses as $response) {
					$this->logger->debug(__FILE__, __LINE__, 'Merge Response: %s', print_r($response, true));

					$newResponse = $this->arrayMerger->merge($newResponse, $response);
				}

				$this->logger->debug(__FILE__, __LINE__, 'New Response: %s', print_r($newResponse, true));

				return $newResponse;
			}
		);

		return $promise;
	}
}
