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

class LogFilePathFinder
{
	/**
	 * Returns the log file path using WC-compatible naming format
	 *
	 * @param string $id
	 * @param string|null $date Optional date (Y-m-d format), defaults to current date
	 * @return string
	 */
	public function getLogFilePath(string $id, ?string $date = null): string
	{
		$logDirectory = $this->getLogDirectory();
		if (empty($logDirectory)) {
			return '';
		}

		$currentDate = $date ?: gmdate('Y-m-d');

		// Generate hash like WooCommerce: source + date combination
		$hashInput = $id . '-' . $currentDate;
		$hash = $this->generateHash($hashInput);

		// WooCommerce naming format: {source}-{date}-{hash}.log
		$filename = sprintf('%s-%s-%s.log', $id, $currentDate, substr($hash, 0, 7));

		return $logDirectory . $filename;
	}

	/**
	 * Get the log directory using WC logic with fallbacks
	 *
	 * @return string
	 */
	public function getLogDirectory(): string
	{
		// Try WC constant first
		if (defined('WC_LOG_DIR')) {
			return $this->trailingslashit(constant('WC_LOG_DIR'));
		}

		// Try WC filter
		if (function_exists('apply_filters')) {
			$logDir = apply_filters('woocommerce_log_directory', '');
			if (!empty($logDir)) {
				return $this->trailingslashit($logDir);
			}
		}

		// Fallback to wp-content/uploads/wc-logs/
		if (function_exists('wp_upload_dir')) {
			$uploadDir = wp_upload_dir(null, false);
			if ($uploadDir && !$uploadDir['error']) {
				return $this->trailingslashit($uploadDir['basedir']) . 'wc-logs/';
			}
		}

		// Ultimate fallback
		if (defined('WP_CONTENT_DIR')) {
			return $this->trailingslashit(constant('WP_CONTENT_DIR')) . 'uploads/wc-logs/';
		}

		return '';
	}

	/**
	 * Generates hash with fallback implementation
	 *
	 * @param string $data
	 * @return string
	 */
	private function generateHash(string $data): string
	{
		if (function_exists('wp_hash')) {
			return wp_hash($data);
		}

		// Fallback to md5 hash
		return md5($data);
	}

	/**
	 * Returns trailing slash string with fallback implementation
	 *
	 * @param string $string
	 * @return string
	 */
	private function trailingslashit(string $string): string
	{
		if (function_exists('trailingslashit')) {
			return trailingslashit($string);
		}

		// Fallback implementation
		return rtrim($string, '/\\') . '/';
	}
}
