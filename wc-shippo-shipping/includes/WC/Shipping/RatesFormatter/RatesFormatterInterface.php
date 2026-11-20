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

namespace OneTeamSoftware\WC\Shipping\RatesFormatter;

interface RatesFormatterInterface
{
	/**
	 * sets display delivery time
	 *
	 * @param bool $displayDeliveryTime
	 * @return RatesFormatterInterface
	 */
	public function withDisplayDeliveryTime(bool $displayDeliveryTime): RatesFormatterInterface;

	/**
	 * sets display tracking type
	 *
	 * @param bool $displayTrackingType
	 * @return RatesFormatterInterface
	 */
	public function withDisplayTrackingType(bool $displayTrackingType): RatesFormatterInterface;

	/**
	 * sets add to delivery days
	 *
	 * @param int $addToDeliveryDays
	 * @return RatesFormatterInterface
	 */
	public function withAddToDeliveryDays(int $addToDeliveryDays): RatesFormatterInterface;

	/**
	 * sets delivery time description template
	 *
	 * @param string $deliveryTimeDescriptionTemplate
	 * @param string $deliveryTimeDescriptionTemplateSingular
	 * @return RatesFormatterInterface
	 */
	public function withDeliveryTimeDescriptionTemplate(string $deliveryTimeDescriptionTemplate, string $deliveryTimeDescriptionTemplateSingular = ''): RatesFormatterInterface;

	/**
	 * returns formatted
	 *
	 * @param array $rates
	 * @return array
	 */
	public function format(array $rates): array;
}
