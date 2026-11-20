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

interface FileDownloaderInterface
{
	/**
	 * downloads file, converts its contents to base64 and sets it to given file array
	 *
	 * @param array $file
	 * @return PromiseInterface
	 */
	public function getFile(array &$file): PromiseInterface;
}
