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

namespace OneTeamSoftware\ShippingCarrier\Shippo\EndPoint\Executor;

use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\Promise;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointFactoryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\RequestExecutorInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\ResponsesMerger;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\PayloadFactoryInterface;
use OneTeamSoftware\ShippingCarrier\Shippo\ShipmentId\ShipmentId;

class ShipmentByRateIdFetcher
{
	/**
	 * @var LoggerInterface
	 */
	private LoggerInterface $logger;

	/**
	 * @var RequestExecutorInterface
	 */
	private RequestExecutorInterface $requestExecutor;

	/**
	 * @var EndPointFactoryInterface
	 */
	private EndPointFactoryInterface $endPointFactory;

	/**
	 * @var PayloadFactoryInterface
	 */
	private PayloadFactoryInterface $payloadFactory;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param RequestExecutorInterface $requestExecutor
	 * @param EndPointFactoryInterface $endPointFactory
	 * @param PayloadFactoryInterface $payloadFactory
	 */
	public function __construct(
		LoggerInterface $logger,
		RequestExecutorInterface $requestExecutor,
		EndPointFactoryInterface $endPointFactory,
		PayloadFactoryInterface $payloadFactory
	) {
		$this->logger = $logger;
		$this->requestExecutor = $requestExecutor;
		$this->endPointFactory = $endPointFactory;
		$this->payloadFactory = $payloadFactory;
	}

	/**
	 * returns a promise for a shipment by a rate id
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function fetch(array $data): PromiseInterface
	{
		$payload = $this->payloadFactory->create($data);

		$promise = new Promise();

		if (empty((new ShipmentId($payload->getShipmentId()))->getRateId())) {
			$promise->resolve([]);

			return $promise;
		}

		$promise = $this->requestExecutor->execute($this->endPointFactory->create('GetRate', $payload));
		$promise = $promise->then(
			function (array $response) use ($data) {
				return $this->addShipmentPartsToResponse($response, $data);
			}
		);

		return $promise;
	}

	/**
	 * adds shipment parts to a given response
	 *
	 * @param array $response
	 * @param array $data
	 * @return PromiseInterface
	 */
	private function addShipmentPartsToResponse(array $response, array $data): PromiseInterface
	{
		$promise = new Promise();
		$promise->resolve($response);

		if (empty($response['shipment']['id'])) {
			return $promise;
		}

		$data['shipment_id'] = $response['shipment']['id'];

		$payload = $this->payloadFactory->create($data);

		$promises = [];
		$promises[] = $promise;
		$promises[] = $this->requestExecutor->execute($this->endPointFactory->create('GetTracking', $payload));
		$promises[] = $this->requestExecutor->execute($this->endPointFactory->create('GetShipment', $payload));

		return (new ResponsesMerger($this->logger))->merge($promises);
	}
}
