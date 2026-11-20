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

use OneTeamSoftware\Logger\AbstractLogger;
use WP_Filesystem_Base;
use WP_Filesystem_Direct;

class Logger extends AbstractLogger
{
	/**
	 * @var string
	 */
	private $id;

	/**
	 * @var bool
	 */
	private $enabled;

	/**
	 * @var string
	 */
	private $traceId;

	/**
	 * @var int Maximum file size before rotation (5MB like WC)
	 */
	private $maxFileSize = 5242880;

	/**
	 * @var string[] Valid log levels
	 */
	private static $validLevels = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

	/**
	 * @var string Cached log file path for current date
	 */
	private $cachedLogFilePath = '';

	/**
	 * @var string Cached date for log file path
	 */
	private $cachedDate = '';

	/**
	 * @var LogFilePathFinder
	 */
	private $pathFinder;

	/**
	 * @var string
	 */
	private $logDirectory;

	/**
	 * constructor
	 *
	 * @param string $id
	 * @param bool $enabled
	 */
	public function __construct(string $id, bool $enabled = false)
	{
		$this->id = $id;
		$this->enabled = $enabled;
		$this->traceId = uniqid();
		$this->pathFinder = new LogFilePathFinder();
		$this->logDirectory = $this->pathFinder->getLogDirectory();
	}

	/**
	 * sets if logged should be enabled
	 *
	 * @param bool $enabled
	 * @return void
	 */
	public function setEnabled(bool $enabled): void
	{
		$this->enabled = $enabled;
	}

	/**
	 * logs a message with a given logger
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
		// do not log if not enabled
		if (!$this->enabled) {
			return;
		}

		// validate log level
		if (!in_array(strtolower($level), self::$validLevels, true)) {
			$level = 'info'; // fallback to info level
		}

		// assemble log message
		if (!empty($args)) {
			$message = sprintf($message, ...$args);
		}

		$message = $this->formatMessage($file, $line, $message);
		$context = ['source' => $this->id, 'trace_id' => $this->traceId];

		// Always use direct file logging (WC-compatible format)
		$this->writeToWCCompatibleLogFile($level, $message, $context);
	}

	/**
	 * formats message
	 *
	 * @param string $file
	 * @param int $line
	 * @param string $message
	 * @return string
	 */
	private function formatMessage(string $file, int $line, string $message): string
	{
		return sprintf('[%s:%s:%s] %s', $this->traceId, basename($file), $line, $message);
	}

	/**
	 * writes message to WC-compatible log file
	 *
	 * The file lives in the WooCommerce log directory (or uploads/wc-logs when
	 * WooCommerce is absent) under WooCommerce's {source}-{date}-{hash}.log
	 * naming, so both the WooCommerce log viewer and our own log readers find
	 * it. A message that cannot be written is dropped: this logger never falls
	 * back to wp-content/debug.log, which is commonly web-readable.
	 *
	 * @param string $level
	 * @param string $message
	 * @param array $context
	 * @return void
	 */
	private function writeToWCCompatibleLogFile(string $level, string $message, array $context): void
	{
		$logFile = $this->getLogFilePath();
		if (empty($logFile) || !$this->ensureLogDirectoryExists()) {
			return;
		}

		// Check file rotation
		if (file_exists($logFile) && filesize($logFile) > $this->maxFileSize) {
			$this->rotateLogFile($logFile);
		}

		// Format log entry like WooCommerce
		$timestamp = gmdate('c');
		$contextJson = !empty($context) ? ' ' . $this->jsonEncode($context) : '';
		$logEntry = sprintf("%s %s %s%s\n", $timestamp, strtoupper($level), $message, $contextJson);

		if (!$this->appendToFile($logFile, $logEntry)) {
			return;
		}

		// Fire WC-compatible action hook
		if (function_exists('do_action')) {
			do_action('woocommerce_logger_log_message', $level, $message, $context, $this->id);
		}
	}

	/**
	 * gets the log file path in WC format (cached for performance)
	 * Uses WooCommerce's standard naming: {source}-{date}-{hash}.log
	 *
	 * @return string
	 */
	private function getLogFilePath(): string
	{
		$currentDate = gmdate('Y-m-d');

		// Use cached path if date hasn't changed
		if ($this->cachedDate === $currentDate && !empty($this->cachedLogFilePath)) {
			return $this->cachedLogFilePath;
		}

		// Get path from LogFilePathFinder
		$this->cachedLogFilePath = $this->pathFinder->getLogFilePath($this->id, $currentDate);
		$this->cachedDate = $currentDate;

		return $this->cachedLogFilePath;
	}

	/**
	 * makes sure the log directory exists, creating and protecting it when missing
	 *
	 * @return bool true when the directory exists
	 */
	private function ensureLogDirectoryExists(): bool
	{
		if (is_dir($this->logDirectory)) {
			return true;
		}

		if (!function_exists('wp_mkdir_p') || !wp_mkdir_p($this->logDirectory)) {
			return false;
		}

		$this->protectLogDirectory();

		return true;
	}

	/**
	 * blocks web access to a log directory this logger created
	 *
	 * Writes an .htaccess that denies access on both Apache 2.4 (Require) and
	 * Apache 2.2 (Deny), plus an empty index.html against directory listing
	 * on servers that ignore .htaccess.
	 *
	 * @return void
	 */
	private function protectLogDirectory(): void
	{
		$filesystem = $this->getFilesystem();
		if ($filesystem === null) {
			return;
		}

		$protectionFiles = [
			'.htaccess' => "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
				. "<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n",
			'index.html' => '',
		];

		foreach ($protectionFiles as $fileName => $fileContent) {
			$protectionFilePath = $this->logDirectory . $fileName;
			if (!file_exists($protectionFilePath)) {
				$filesystem->put_contents($protectionFilePath, $fileContent, 0644);
			}
		}
	}

	/**
	 * rotates log file when it exceeds size limit
	 *
	 * Keeps the {file}.1 .. {file}.10 naming WooCommerce uses; the oldest is deleted.
	 *
	 * @param string $logFile
	 * @return void
	 */
	private function rotateLogFile(string $logFile): void
	{
		$filesystem = $this->getFilesystem();
		if ($filesystem === null || !function_exists('wp_delete_file')) {
			return;
		}

		// Rotate up to 10 files (like WC)
		for ($rotationIndex = 10; $rotationIndex > 0; $rotationIndex--) {
			$olderFile = $logFile . '.' . $rotationIndex;
			if (!file_exists($olderFile)) {
				continue;
			}

			if ($rotationIndex === 10) {
				wp_delete_file($olderFile);
			} else {
				$filesystem->move($olderFile, $logFile . '.' . ($rotationIndex + 1), true);
			}
		}

		// Move current log to .1
		$filesystem->move($logFile, $logFile . '.1', true);
	}

	/**
	 * returns the initialised WordPress filesystem, or null when it cannot be used
	 *
	 * @return \WP_Filesystem_Base|null
	 */
	private function getFilesystem(): ?WP_Filesystem_Base
	{
		// Always the direct class, never the global $wp_filesystem: these are
		// local paths the PHP process already writes to. On a site whose
		// filesystem method is ftpext/ssh2, WP_Filesystem() leaves an
		// UNCONNECTED transport in the global when it cannot connect, and its
		// move() then passed a null link to ftp_rename() - a TypeError on PHP
		// 8.1+ on every log line once the file reached the rotation size.
		if (!class_exists('WP_Filesystem_Direct')) {
			if (!defined('ABSPATH') || !file_exists(ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php')) {
				return null;
			}

			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		}

		// No FS_CHMOD_* here: those are wp-config constants. The only direct
		// method that reads one is put_contents() without a mode, and every
		// put_contents() call in this class passes its mode explicitly.
		return new WP_Filesystem_Direct(null);
	}

	/**
	 * appends content to a file
	 *
	 * WP_Filesystem has no append, and emulating one with get_contents() +
	 * put_contents() rewrites up to 5MB per line and loses lines to concurrent
	 * requests. error_log() message type 3 is PHP's built-in atomic append to a
	 * named file; it is used here only as that append, never for debug output.
	 *
	 * @param string $filePath
	 * @param string $content
	 * @return bool Success status
	 */
	private function appendToFile(string $filePath, string $content): bool
	{
		// Silenced: an unwritable log must not print a warning into the
		// admin-ajax or REST JSON response of the request that logged.
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- append to our own protected log file, see docblock.
		return @error_log($content, 3, $filePath);
	}

	/**
	 * encodes data as JSON with fallback implementation
	 *
	 * @param mixed $data
	 * @return string
	 */
	private function jsonEncode($data): string
	{
		if (function_exists('wp_json_encode')) {
			return wp_json_encode($data);
		}

		// Fallback to built-in json_encode
		$result = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		return $result !== false ? $result : '{}';
	}
}
