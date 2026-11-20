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

class MaxRateCost implements RateFilterInterface
{
	private LoggerInterface $logger;

	private float $maxRateCost;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param float $maxRateCost
	 */
	public function __construct(LoggerInterface $logger, float $maxRateCost)
	{
		$this->logger = $logger;
		$this->maxRateCost = $maxRateCost;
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

		if ($rate['cost'] > $this->maxRateCost) {
			// @codingStandardsIgnoreLine
			$this->logger->debug(__FILE__, __LINE__, 'Service %s rate %s is greater than %s, so reset it', $rate['service'], $rate['cost'], $this->maxRateCost);
			$rate = [];
		}

		return $rate;
	}
}
