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

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\FileDownloader\FileDownloaderInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\FileDownloader\FilesDownloaderInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\FileDownloader\ManifestFilesDownloader;

class CreateManifestExecutor extends AbstractExecutorWithFilesDownloader
{
	/**
	 * returns files downloader
	 *
	 * @param FileDownloaderInterface $fileDownloader
	 * @return FilesDownloaderInterface
	 */
	protected function getFilesDownloader(FileDownloaderInterface $fileDownloader): FilesDownloaderInterface
	{
		return new ManifestFilesDownloader($fileDownloader);
	}
}
