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
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\Executor\BuyShipmentExecutor as BaseBuyShipmentExecutor;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\RequestExecutorInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\ResponsesMerger;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\FeaturesInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\PayloadFactoryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;

class BuyShipmentExecutor extends BaseBuyShipmentExecutor
{
	/**
	 * @var ShipmentByRateIdFetcher
	 */
	private ShipmentByRateIdFetcher $shipmentByRateIdFetcher;

	/**
	 * constructor
	 *
	 * @param FeaturesInterface $features
	 * @param TypesInterface $types
	 * @param LoggerInterface $logger
	 * @param RequestExecutorInterface $requestExecutor
	 * @param EndPointFactoryInterface $endPointFactory
	 * @param PayloadFactoryInterface $payloadFactory
	 * @param string $endPointName
	 */
	public function __construct(
		FeaturesInterface $features,
		TypesInterface $types,
		LoggerInterface $logger,
		RequestExecutorInterface $requestExecutor,
		EndPointFactoryInterface $endPointFactory,
		PayloadFactoryInterface $payloadFactory,
		string $endPointName
	) {
		parent::__construct(
			$features,
			$types,
			$logger,
			$requestExecutor,
			$endPointFactory,
			$payloadFactory,
			$endPointName
		);

		$this->shipmentByRateIdFetcher = new ShipmentByRateIdFetcher(
			$this->logger,
			$this->requestExecutor,
			$this->endPointFactory,
			$this->payloadFactory
		);
	}

	/**
	 * execute request to the endpoint
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function execute(array $data): PromiseInterface
	{
		$promise = parent::execute($data);
		$promise = $promise->then(
			function (array $response) use ($data) {
				return $this->addShipmentData($response, $data);
			}
		);

		return $promise;
	}

	/**
	 * returns a promise to add shipment data to a given response
	 *
	 * @param array $response
	 * @param array $data
	 * @return PromiseInterface
	 */
	private function addShipmentData(array $response, array $data): PromiseInterface
	{
		$promise = new Promise();
		$promise->resolve($response);

		if (empty($response['shipment']['id'])) {
			return $promise;
		}

		$data['shipment_id'] = $response['shipment']['id'];

		$promises = [];
		$promises[] = $this->shipmentByRateIdFetcher->fetch($data);
		$promises[] = $promise;

		return (new ResponsesMerger($this->logger))->merge($promises);
	}
}
