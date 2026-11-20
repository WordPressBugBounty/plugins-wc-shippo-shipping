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

namespace OneTeamSoftware\WC\Shipping\ParcelInfoFormatter;

class ParcelInfoFormatter
{
	private string $id;

	private string $dimensionUnit;

	private string $weightUnit;

	/**
	 * ParcelInfoFormatter constructor.
	 *
	 * @param string $id            The identifier.
	 * @param string $dimensionUnit The unit used for parcel dimensions.
	 * @param string $weightUnit    The unit used for parcel weight.
	 */
	public function __construct(string $id, string $dimensionUnit, string $weightUnit)
	{
		$this->id = $id;
		$this->dimensionUnit = $dimensionUnit;
		$this->weightUnit = $weightUnit;
	}

	/**
	 * Generate the formatted parcel info.
	 *
	 * @param array $parcel The parcel data.
	 * @return string The formatted info for the parcel.
	 */
	public function formatParcel(array $parcel): string
	{
		$parcelDescription = $this->formatParcelDescription($parcel);
		$itemsDescription = $this->formatParcelItems($parcel['items']);

		return $parcelDescription . $itemsDescription;
	}

	/**
	 * Format the main description of the parcel.
	 *
	 * @param array $parcel The parcel data.
	 * @return string The formatted description.
	 */
	private function formatParcelDescription(array $parcel): string
	{
		return sprintf(
			'<strong>%s:</strong> %s, <strong>%s:</strong> %sx%sx%s%s, <strong>%s:</strong> %s%s',
			__('Box Name', $this->id),
			esc_html($parcel['boxName'] ?? __('None', $this->id)),
			__('Parcel Dimensions', $this->id),
			esc_html($parcel['length'] ?? 0.0),
			esc_html($parcel['width'] ?? 0.0),
			esc_html($parcel['height'] ?? 0.0),
			esc_html($this->dimensionUnit),
			__('Parcel Weight', $this->id),
			esc_html($parcel['weight'] ?? 0.0),
			esc_html($this->weightUnit)
		);
	}

	/**
	 * Format the description of items inside the parcel.
	 *
	 * @param array $items The items inside the parcel.
	 * @return string The formatted items description.
	 */
	private function formatParcelItems(array $items): string
	{
		$itemsDescription = sprintf('<br/><br/><strong>%s:</strong>', __('Items', $this->id));

		foreach ($items as $item) {
			$itemsDescription .= $this->formatSingleItem($item);
		}

		return $itemsDescription;
	}

	/**
	 * Format the description of a single item inside the parcel.
	 *
	 * @param array $item The item data.
	 * @return string The formatted item description.
	 */
	private function formatSingleItem(array $item): string
	{
		return sprintf(
			'<li><strong>%s:</strong> %s, <strong>%s:</strong> %sx%sx%s%s, <strong>%s:</strong> %s%s, <strong>%s:</strong> %s</li>',
			__('Item Name', $this->id),
			esc_html($item['name'] ?? __('None', $this->id)),
			__('Item Dimensions', $this->id),
			esc_html($item['length'] ?? 0.0),
			esc_html($item['width'] ?? 0.0),
			esc_html($item['height'] ?? 0.0),
			esc_html($this->dimensionUnit),
			__('Item Weight', $this->id),
			esc_html($item['weight'] ?? 0.0),
			esc_html($this->weightUnit),
			__('Item Quantity', $this->id),
			esc_html($item['quantity'] ?? 0)
		);
	}
}
