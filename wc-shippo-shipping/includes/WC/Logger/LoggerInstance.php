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

namespace OneTeamSoftware\WC\Logger;

// phpcs:disable SlevomatCodingStandard.TypeHints.PropertyTypeHint.MissingNativeTypeHint -- Consumers still declare PHP 7.3 (wc-instant-shipping-labels-pro, wc-products-visibility-pro, wp-simple-rest-api-authentication); native property types are 7.4+.

class LoggerInstance
{
	/**
	 * @var array<string, Logger>
	 */
	private static $instances = [];

	/**
	 * returns instance of a logger for a given id
	 *
	 * @param string $id
	 * @return Logger
	 */
	public static function getInstance(string $id): Logger
	{
		if (empty(self::$instances[$id])) {
			self::$instances[$id] = new Logger($id);
		}

		return self::$instances[$id];
	}
}
