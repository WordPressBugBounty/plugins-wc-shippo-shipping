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

namespace OneTeamSoftware\WC\Shipping;

use OneTeamSoftware\Logger\LoggerInterface;

class PackagePropertiesBuilder
{
	protected LoggerInterface $logger;

	/**
	 * @var mixed[]
	 */
	protected array $settings;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 */
	public function __construct(LoggerInterface $logger)
	{
		$this->logger = $logger;
		$this->settings = [];
	}

	/**
	 * set settings
	 *
	 * @param array $settings
	 * @return void
	 */
	public function setSettings(array $settings): void
	{
		$this->settings = $settings;

		$this->logger->debug(__FILE__, __LINE__, 'setSettings: %s', print_r($this->settings, true));
	}

	/**
	 * returns package properties
	 *
	 * Free edition is rule-free: it only ever emits the GLOBAL
	 * signature / mediaMail settings (no per-product conditions).
	 * The $items argument is accepted to preserve the public interface
	 * consumed by ShippingMethod, but is intentionally unused here.
	 *
	 * @param array $items
	 * @return array
	 */
	public function getPackageProperties(array $items): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'getPackageProperties');

		$properties = [];
		$properties += $this->getSignatureProperties([]);
		$properties += $this->getMediaMailProperties([]);

		return $properties;
	}

	/**
	 * returns global signature properties
	 *
	 * @param array $matches (unused in the free base; kept for signature parity with PRO)
	 * @return array
	 */
	protected function getSignatureProperties(array $matches): array
	{
		$properties = [];
		$properties['signature'] = $this->settings['signature'] ?? 'no';
		$properties['signature_type'] = $this->settings['signature_type'] ?? '';

		$this->logger->debug(__FILE__, __LINE__, 'Signature properties: %s', print_r($properties, true));

		return $properties;
	}

	/**
	 * returns global media mail properties
	 *
	 * @param array $matches (unused in the free base; kept for signature parity with PRO)
	 * @return array
	 */
	protected function getMediaMailProperties(array $matches): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'getPackageMediaProperties');

		$mediaMail = $this->settings['mediaMail'] ?? 'exclude';

		$this->logger->debug(__FILE__, __LINE__, 'Media Mail: %s', $mediaMail);

		return ['mediaMail' => $mediaMail];
	}
}
