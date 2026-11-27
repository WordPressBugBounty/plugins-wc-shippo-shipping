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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\FileDownloader;

use OneTeamSoftware\Packages\GuzzleHttp\Promise\Promise;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\Utils;

class ShipmentFilesDownloader implements FilesDownloaderInterface
{
	/**
	 * @var FileDownloaderInterface
	 */
	protected FileDownloaderInterface $fileDownloader;

	/**
	 * constructor
	 *
	 * @param FileDownloaderInterface $fileDownloader
	 */
	public function __construct(FileDownloaderInterface $fileDownloader)
	{
		$this->fileDownloader = $fileDownloader;
	}

	/**
	 * downloads all files for a given response
	 *
	 * @param array $response
	 * @return PromiseInterface
	 */
	public function getFiles(array $response): PromiseInterface
	{
		$promise = new Promise();
		$promise->resolve($response);

		if (empty($response['shipment'])) {
			return $promise;
		}

		$promises = [];

		$shipment = &$response['shipment'];

		if (false === empty($shipment['postage_label']) && is_array($shipment['postage_label'])) {
			foreach ($shipment['postage_label'] as &$file) {
				$promises[] = $this->fileDownloader->getFile($file);
			}
		}

		if (false === empty($shipment['forms']) && is_array($shipment['forms'])) {
			foreach ($shipment['forms'] as &$file) {
				$promises[] = $this->fileDownloader->getFile($file);
			}
		}

		if (false === empty($promises)) {
			$promise = Utils::all($promises);
			$promise = $promise->then(
				function () use ($response) {
					return $response;
				}
			);
		}

		return $promise;
	}
}
