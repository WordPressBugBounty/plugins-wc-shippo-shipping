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

class MaxNumberOfRates implements RatesFilterInterface
{
	private LoggerInterface $logger;

	private int $maxNumberOfRates;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param int $maxNumberOfRates
	 */
	public function __construct(LoggerInterface $logger, int $maxNumberOfRates)
	{
		$this->logger = $logger;
		$this->maxNumberOfRates = $maxNumberOfRates;
	}

	/**
	 * keeps only a specified max number of rates
	 *
	 * @param array $rates
	 * @return array
	 */
	public function filter(array $rates): array
	{
		$numberOfRates = count($rates);
		if ($this->maxNumberOfRates < 0 || $this->maxNumberOfRates >= $numberOfRates) {
			return $rates;
		}

		$this->logger->debug(__FILE__, __LINE__, 'We have %d rates, but we want display only %d rates', $numberOfRates, $this->maxNumberOfRates);

		$rates = array_slice($rates, 0, $this->maxNumberOfRates);

		return $rates;
	}
}
