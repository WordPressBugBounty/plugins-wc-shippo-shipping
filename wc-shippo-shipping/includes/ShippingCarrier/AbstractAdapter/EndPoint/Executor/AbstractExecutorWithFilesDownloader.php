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
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\FileDownloader\FileDownloader;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\FileDownloader\FileDownloaderInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\FileDownloader\FilesDownloaderInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\FileDownloader\FilesDownloaderPromise;

abstract class AbstractExecutorWithFilesDownloader extends AbstractExecutor
{
	/**
	 * execute request to the endpoint
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function execute(array $data): PromiseInterface
	{
		$endPoint = $this->endPointFactory->create($this->endPointName, $this->payloadFactory->create($data));

		$promise = $this->requestExecutor->execute($endPoint);

		$filesDownloaderPromise = new FilesDownloaderPromise(
			$this->getFilesDownloader(new FileDownloader($this->requestExecutor->getClient(), $this->logger))
		);

		$promise = $filesDownloaderPromise->addPromise($promise);

		return $promise;
	}

	/**
	 * returns files downloader
	 *
	 * @param FileDownloaderInterface $fileDownloader
	 * @return FilesDownloaderInterface
	 */
	abstract protected function getFilesDownloader(FileDownloaderInterface $fileDownloader): FilesDownloaderInterface;
}
