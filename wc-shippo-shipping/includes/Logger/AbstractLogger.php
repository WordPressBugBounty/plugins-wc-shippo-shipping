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

abstract class AbstractLogger implements LoggerInterface
{
	/**
	 * log a message for with debug level
	 *
	 * @param string $file
	 * @param int $line
	 * @param string $message
	 * @param mixed ...$args
	 * @return void
	 */
	public function debug(string $file, int $line, string $message, ...$args): void
	{
		$this->log('debug', $file, $line, $message, ...$args);
	}

	/**
	 * log a message for with info level
	 *
	 * @param string $file
	 * @param int $line
	 * @param string $message
	 * @param mixed ...$args
	 * @return void
	 */
	public function info(string $file, int $line, string $message, ...$args): void
	{
		$this->log('info', $file, $line, $message, ...$args);
	}

	/**
	 * log a message for with notice level
	 *
	 * @param string $file
	 * @param int $line
	 * @param string $message
	 * @param mixed ...$args
	 * @return void
	 */
	public function notice(string $file, int $line, string $message, ...$args): void
	{
		$this->log('notice', $file, $line, $message, ...$args);
	}

	/**
	 * log a message for with warning level
	 *
	 * @param string $file
	 * @param int $line
	 * @param string $message
	 * @param mixed ...$args
	 * @return void
	 */
	public function warning(string $file, int $line, string $message, ...$args): void
	{
		$this->log('warning', $file, $line, $message, ...$args);
	}

	/**
	 * log a message for with error level
	 *
	 * @param string $file
	 * @param int $line
	 * @param string $message
	 * @param mixed ...$args
	 * @return void
	 */
	public function error(string $file, int $line, string $message, ...$args): void
	{
		$this->log('error', $file, $line, $message, ...$args);
	}

	/**
	 * log a message for with critical level
	 *
	 * @param string $file
	 * @param int $line
	 * @param string $message
	 * @param mixed ...$args
	 * @return void
	 */
	public function critical(string $file, int $line, string $message, ...$args): void
	{
		$this->log('critical', $file, $line, $message, ...$args);
	}

	/**
	 * log a message for with alert level
	 *
	 * @param string $file
	 * @param int $line
	 * @param string $message
	 * @param mixed ...$args
	 * @return void
	 */
	public function alert(string $file, int $line, string $message, ...$args): void
	{
		$this->log('alert', $file, $line, $message, ...$args);
	}

	/**
	 * log a message for with emergency level
	 *
	 * @param string $file
	 * @param int $line
	 * @param string $message
	 * @param mixed ...$args
	 * @return void
	 */
	public function emergency(string $file, int $line, string $message, ...$args): void
	{
		$this->log('emergency', $file, $line, $message, ...$args);
	}
}
