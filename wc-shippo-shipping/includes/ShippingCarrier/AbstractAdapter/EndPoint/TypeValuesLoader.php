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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint;

use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\Utils;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\Executor\ExecutorFactoryInterface;

class TypeValuesLoader
{
	/**
	 * @var LoggerInterface
	 */
	protected LoggerInterface $logger;

	/**
	 * @var ExecutorFactoryInterface
	 */
	protected ExecutorFactoryInterface $executorFactory;

	/**
	 * @var array<mixed>
	 */
	protected array $messages;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param ExecutorFactoryInterface $executorFactory
	 */
	public function __construct(
		LoggerInterface $logger,
		ExecutorFactoryInterface $executorFactory
	) {
		$this->logger = $logger;
		$this->executorFactory = $executorFactory;
		$this->messages = [];
	}

	/**
	 * returns messages
	 *
	 * @return array
	 */
	public function getMessages(): array
	{
		return $this->messages;
	}

	/**
	 * loads types and messages into provided parameters
	 *
	 * @param array $data
	 * @return array
	 */
	public function load(array $data): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'load, data: %s', print_r($data, true));

		$typeValues = [];
		$this->messages = [];
		$promises = [];

		$promises[] = $this->executorFactory->create('GetCarriers')->execute($data)->then(
			function (array $response) use (&$typeValues): void {
				$this->fetchResponseValuesInto($response, $typeValues);
			}
		);

		$promises[] = $this->executorFactory->create('GetStores')->execute($data)->then(
			function (array $response) use (&$typeValues): void {
				$this->fetchResponseValuesInto($response, $typeValues);
			}
		);

		$promises[] = $this->executorFactory->create('GetWarehouses')->execute($data)->then(
			function (array $response) use (&$typeValues): void {
				$this->fetchResponseValuesInto($response, $typeValues);
			}
		);

		Utils::unwrap($promises);

		if (false === empty($typeValues['carriers']) && is_array($typeValues['carriers'])) {
			$this->logger->debug(__FILE__, __LINE__, 'We have carriers, try to load package types and services');

			$data['carriers'] = array_keys($typeValues['carriers']);

			$promises = [];

			$promises[] = $this->executorFactory->create('GetPackageTypes')->execute($data)->then(
				function (array $response) use (&$typeValues): void {
					$this->fetchResponseValuesInto($response, $typeValues);
				}
			);

			$promises[] = $this->executorFactory->create('GetServices')->execute($data)->then(
				function (array $response) use (&$typeValues): void {
					$this->fetchResponseValuesInto($response, $typeValues);
				}
			);

			Utils::unwrap($promises);
		}

		$this->logger->debug(__FILE__, __LINE__, 'typeValues: %s', print_r($typeValues, true));

		return $typeValues;
	}

	/**
	 * fetches response values into array of values and messages
	 *
	 * @param array $response
	 * @param array $values
	 * @return void
	 */
	protected function fetchResponseValuesInto(array $response, array &$values): void
	{
		$this->logger->debug(__FILE__, __LINE__, 'fetchResponseValuesInto, response: %s', print_r($response, true));

		if (empty($response) || !is_array($response)) {
			$response = [];
		}

		if (false === empty($response['messages']) && is_array($response['messages'])) {
			$this->messages = array_merge($this->messages, $response['messages']);
			unset($response['messages']);
		}

		foreach ($response as $key => $keyValues) {
			if (!is_array($keyValues)) {
				$this->logger->debug(__FILE__, __LINE__, 'Skip non-array response key %s: %s', (string)$key, print_r($keyValues, true));
				continue;
			}

			if (empty($values[$key])) {
				$values[$key] = [];
			}

			$values[$key] += array_map(function ($value) {
				return is_array($value) ? current($value) : $value;
			}, $keyValues);
		}

		$this->logger->debug(__FILE__, __LINE__, 'fetchResponseValuesInto, values: %s', print_r($values, true));
	}
}
