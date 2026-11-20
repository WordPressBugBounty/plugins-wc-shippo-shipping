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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\Executor;

use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\ResponsesMerger;

class ExecutorPerCarrier extends Executor
{
	/**
	 * execute request to the endpoint
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function execute(array $data): PromiseInterface
	{
		if (false === $this->features->hasRequestPerCarrierFeature()) {
			return parent::execute($data);
		}

		$carriers = $this->getCarriers($data);

		$promises = [];
		foreach ($carriers as $carrier) {
			$data['carrier'] = $carrier;
			$promises[] = parent::execute($data);
		}

		return (new ResponsesMerger($this->logger))->merge($promises);
	}

	/**
	 * returns a list of carriers
	 *
	 * @param array $data
	 * @return array
	 */
	private function getCarriers(array $data): array
	{
		$carriers = [$data['carrier'] ?? ''];

		if (false === empty($data['carriers']) && is_array($data['carriers'])) {
			$carriers = $data['carriers'];
		} elseif (false === empty($this->types->getCarriers())) {
			$carriers = array_keys($this->types->getCarriers()->toArray());
		}

		$this->logger->debug(__FILE__, __LINE__, 'getCarriers: %s', print_r($carriers, true));

		return $carriers;
	}
}
