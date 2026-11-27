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

use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\Promise;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\ClientInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\Request;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\ResponseHandler;

class FileDownloader implements FileDownloaderInterface
{
	/**
	 * @var LoggerInterface
	 */
	protected LoggerInterface $logger;

	/**
	 * @var ClientInterface
	 */
	protected ClientInterface $client;

	/**
	 * constructor
	 *
	 * @param ClientInterface $client
	 * @param LoggerInterface $logger
	 */
	public function __construct(ClientInterface $client, LoggerInterface $logger)
	{
		$this->client = $client;
		$this->logger = $logger;
	}

	/**
	 * downloads file, converts its contents to base64 and sets it to given file array
	 *
	 * @param array $file
	 * @return PromiseInterface
	 */
	public function getFile(array &$file): PromiseInterface
	{
		if (false === empty($file['base64']) || empty($file['url'])) {
			$promise = new Promise();
			$promise->resolve($file);

			return $promise;
		}

		$promise = $this->client->sendAsync(new Request('GET', $file['url']), new ResponseHandler());
		$promise = $promise->then(function (array $response) use (&$file) {
			if (200 === $response['code'] && false === empty($response['contents'])) {
				$file['base64'] = base64_encode($response['contents']);
			}

			return $file;
		});

		return $promise;
	}
}
