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

use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;

class FilesDownloaderPromise
{
	/**
	 * @var FilesDownloaderInterface
	 */
	protected FilesDownloaderInterface $filesDownloader;

	/**
	 * constructor
	 *
	 * @param FilesDownloaderInterface $filesDownloader
	 */
	public function __construct(FilesDownloaderInterface $filesDownloader)
	{
		$this->filesDownloader = $filesDownloader;
	}

	/**
	 * adds promise to downloads all files from the result of a given promise
	 *
	 * @param PromiseInterface $promise
	 * @return PromiseInterface
	 */
	public function addPromise(PromiseInterface $promise): PromiseInterface
	{
		$promise = $promise->then(
			function (array $response) {
				return $this->filesDownloader->getFiles($response);
			}
		);

		return $promise;
	}
}
