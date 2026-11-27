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

namespace OneTeamSoftware\Logger;

class EchoLogger extends AbstractLogger
{
	/**
	 * prints message for a given level
	 *
	 * @param string $level
	 * @param string $file
	 * @param int $line
	 * @param string $message
	 * @param mixed ...$args
	 * @return void
	 */
	public function log(string $level, string $file, int $line, string $message, ...$args): void
	{
		$output = sprintf("[%s:%s] %s\n", basename($file), $line, sprintf($message, ...$args));

		// Escaped, not raw: the log line renders in a browser view of the
		// stream, and an injected message must not become markup there.
		echo esc_html($output);
	}
}
