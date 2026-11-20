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

class AddToRate implements RateFilterInterface
{
	private LoggerInterface $logger;

	private string $service;

	private float $addValue;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param string $service
	 * @param float $addValue
	 */
	public function __construct(LoggerInterface $logger, string $service, float $addValue)
	{
		$this->logger = $logger;
		$this->service = $service;
		$this->addValue = $addValue;
	}

	/**
	 * adds a addValue to supported rates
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
			$newCost = $cost + $this->addValue;
			if ($newCost < 0) {
				$newCost = 0;
			}

			// @codingStandardsIgnoreLine
			$this->logger->debug(__FILE__, __LINE__, 'Service %s, cost %s (add %s), new cost: %s', $rate['service'], $cost, $this->addValue, $newCost);

			$rate['cost'] = $newCost;
		}

		return $rate;
	}
}
