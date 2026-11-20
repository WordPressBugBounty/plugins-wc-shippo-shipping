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
use OneTeamSoftware\Packages\GuzzleHttp\Promise\Utils;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointFactoryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\Executor\AbstractExecutor;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\RequestExecutorInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\ResponsesMerger;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\FeaturesInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\PayloadFactoryInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;

class GetShipmentsExecutor extends AbstractExecutor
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
		$endPoint = $this->endPointFactory->create('GetTransactions', $this->payloadFactory->create($data));

		$promise = $this->requestExecutor->execute($endPoint);
		$promise = $this->addShipmentsToTransationsPromise($promise, $data);
		$promise = $this->addClearingOfEmptyShipments($promise);

		return $promise;
	}

	/**
	 * adds loading of shipments to the promise of transactions
	 *
	 * @param PromiseInterface $promise
	 * @param array $data
	 * @return PromiseInterface
	 */
	private function addShipmentsToTransationsPromise(PromiseInterface $promise, array $data): PromiseInterface
	{
		$promise = $promise->then(
			function (array $response) use ($data) {
				$promises = [];

				if (empty($response['shipments']) || !is_array($response['shipments'])) {
					$this->logger->debug(__FILE__, __LINE__, 'Invalid or empty shipments data in API response: %s', print_r($response, true));

					return Utils::all($promises);
				}

				foreach ($response['shipments'] as $transaction) {
					$promises[] = $this->addShipmentToTransaction($transaction, $data);
				}

				return Utils::all($promises);
			}
		);

		return $promise;
	}

	/**
	 * adds shipment data to a given response
	 *
	 * @param array $transaction
	 * @param array $data
	 * @return PromiseInterface
	 */
	private function addShipmentToTransaction(array $transaction, array $data): PromiseInterface
	{
		$response = [];
		if (false === empty($transaction['id'])) {
			$response['shipment'] = $transaction;
		}

		$promise = new Promise();
		$promise->resolve($response);

		if (empty($transaction['id'])) {
			return $promise;
		}

		unset($transaction['postage_label']);
		unset($transaction['forms']);

		$data['shipment_id'] = $transaction['id'];

		$promises = [];
		$promises[] = $promise;
		$promises[] = $this->shipmentByRateIdFetcher->fetch($data);

		return (new ResponsesMerger($this->logger))->merge($promises);
	}

	/**
	 * adds clearing of empty shipments
	 *
	 * @param PromiseInterface $promise
	 * @return PromiseInterface
	 */
	private function addClearingOfEmptyShipments(PromiseInterface $promise): PromiseInterface
	{
		$promise = $promise->then(
			function (array $responses) {
				$newResponse = ['shipments' => []];

				foreach ($responses as $response) {
					if (false === empty($response['shipment'])) {
						$newResponse['shipments'][] = $response['shipment'];
					}
				}

				$promise = new Promise();
				$promise->resolve($newResponse);

				return $promise;
			}
		);

		return $promise;
	}
}
