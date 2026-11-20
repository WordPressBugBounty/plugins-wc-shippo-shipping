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

namespace OneTeamSoftware\AutoLoader;

if (!class_exists(__NAMESPACE__ . '\\AutoLoader') && file_exists(__DIR__ . '/AutoLoader/AutoLoader.php')) {
	require_once(__DIR__ . '/AutoLoader/AutoLoader.php');
}

if (class_exists(__NAMESPACE__ . '\\AutoLoader')) {
	// A consuming plugin can define ONETEAMSOFTWARE_AUTOLOADER_PREPEND=true
	// before including this file to request that its autoloaders be PREPENDED
	// to the SPL autoload queue. This lets a plugin that ships the canonical
	// source of OneTeamSoftware shared classes (e.g. a "Pro" plugin built
	// from the upstream source) guarantee its versions win over any older
	// sibling plugin's autoloader, regardless of plugin load order. When the
	// constant is undefined or false, autoloaders are appended (the original
	// default behaviour, preserved for backward compatibility).
	$shouldPrependAutoLoader = defined('ONETEAMSOFTWARE_AUTOLOADER_PREPEND')
		&& ONETEAMSOFTWARE_AUTOLOADER_PREPEND === true;
	(new AutoLoader(__DIR__, 'OneTeamSoftware\\WooCommerce\\'))->register($shouldPrependAutoLoader);
	(new AutoLoader(__DIR__, 'OneTeamSoftware\\'))->register($shouldPrependAutoLoader);
}
