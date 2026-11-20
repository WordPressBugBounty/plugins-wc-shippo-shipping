<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Parcel;

interface PackerInterface
{
	/**
	 * Set the packing settings.
	 *
	 * @param array $settings
	 * @return void
	 */
	public function setSettings(array $settings): void;

	/**
	 * Pack the given package contents into parcels.
	 *
	 * @param array $packageContents
	 * @return array
	 */
	public function pack(array $packageContents): array;
}
