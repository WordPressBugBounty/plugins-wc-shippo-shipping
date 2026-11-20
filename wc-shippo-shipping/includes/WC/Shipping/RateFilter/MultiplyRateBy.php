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

namespace OneTeamSoftware\WC\Shipping\RateFilter;

use OneTeamSoftware\Logger\LoggerInterface;

class MultiplyRateBy implements RateFilterInterface
{
	private LoggerInterface $logger;

	private string $service;

	private float $multiplyByValue;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param string $service
	 * @param float $multiplyByValue
	 */
	public function __construct(LoggerInterface $logger, string $service, float $multiplyByValue)
	{
		$this->logger = $logger;
		$this->service = $service;
		$this->multiplyByValue = $multiplyByValue;
	}

	/**
	 * adds a multiplyByValue to supported rates
	 *
	 * @param array $rate
	 * @return array
	 */
	public function filter(array $rate): array
	{
		if (!isset($rate['service']) || !isset($rate['cost'])) {
			return [];
		}

		if (empty($this->service) || $rate['service'] === $this->service) {
			$cost = floatval($rate['cost']);
			$newCost = $cost * $this->multiplyByValue;

			// @codingStandardsIgnoreLine
			$this->logger->debug(__FILE__, __LINE__, 'Service %s, cost %s (multiply by %s), new cost: %s', $rate['service'], $cost, $this->multiplyByValue, $newCost);

			$rate['cost'] = $newCost;
		}

		return $rate;
	}
}
