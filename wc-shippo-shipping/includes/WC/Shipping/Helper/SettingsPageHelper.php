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

namespace OneTeamSoftware\WC\Shipping\Helper;

use WC_Shipping_Zones;

class SettingsPageHelper
{
	/**
	 * Returns true when current instance settings page belongs to given shipping method.
	 *
	 * @param string $methodId
	 * @return bool
	 */
	public static function isMatchingInstancePage(string $methodId): bool
	{
		if (!isset($_GET['instance_id'])) {
			return false;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- admin page detection
		$instanceId = absint(wp_unslash($_GET['instance_id']));
		if ($instanceId <= 0 || !class_exists('WC_Shipping_Zones')) {
			return false;
		}

		$method = WC_Shipping_Zones::get_shipping_method($instanceId);
		if (!is_object($method)) {
			return false;
		}

		$currentMethodId = '';
		if (isset($method->id) && is_string($method->id)) {
			$currentMethodId = $method->id;
		} elseif (method_exists($method, 'get_method_id')) {
			$currentMethodId = (string) $method->get_method_id();
		}

		return $currentMethodId === $methodId;
	}
}
