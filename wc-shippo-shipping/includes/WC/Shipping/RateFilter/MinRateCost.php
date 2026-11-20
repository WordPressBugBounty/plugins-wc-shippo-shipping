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

class MinRateCost implements RateFilterInterface
{
	private LoggerInterface $logger;

	private float $minRateCost;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param float $minRateCost
	 */
	public function __construct(LoggerInterface $logger, float $minRateCost)
	{
		$this->logger = $logger;
		$this->minRateCost = $minRateCost;
	}

	/**
	 * keeps rates when their cost is greater than
	 *
	 * @param array $rate
	 * @return array
	 */
	public function filter(array $rate): array
	{
		if (!isset($rate['service']) || !isset($rate['cost'])) {
			return [];
		}

		if ($rate['cost'] < $this->minRateCost) {
			$this->logger->debug(__FILE__, __LINE__, 'Service %s rate %s is less than %s, so reset it', $rate['service'], $rate['cost'], $this->minRateCost); //phpcs:ignore
			$rate = [];
		}

		return $rate;
	}
}
