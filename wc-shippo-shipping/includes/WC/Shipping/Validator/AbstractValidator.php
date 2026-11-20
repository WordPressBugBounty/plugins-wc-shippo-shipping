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

namespace OneTeamSoftware\WC\Shipping\Validator;

use OneTeamSoftware\WC\Logger\Logger;
use OneTeamSoftware\WC\Shipping\Plugin;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;
use OneTeamSoftware\WP\FormSectionValidator\ValidatorInterface;
use Throwable;

/**
 * Abstract base validator
 *
 * Provides common functionality for all validators including
 * plugin access, logging, and result creation helpers.
 */
abstract class AbstractValidator implements ValidatorInterface
{
	/**
	 * Result array key for success flag
	 */
	protected const RESULT_SUCCESS = 'success';

	/**
	 * Result array key for transient failure flag
	 */
	protected const RESULT_TRANSIENT = 'transient';

	/**
	 * Result array key for rates data
	 */
	protected const RESULT_RATES = 'rates';

	/**
	 * Result array key for destination data
	 */
	protected const RESULT_DESTINATION = 'destination';

	/**
	 * Result array key for error message
	 */
	protected const RESULT_ERROR = 'error';

	/**
	 * Transient error patterns matched against exception messages
	 *
	 * @var string[]
	 */
	protected const TRANSIENT_ERROR_PATTERNS = [
		'timeout',
		'timed out',
		'rate limit',
		'too many request',
		'throttl',
		'temporarily unavailable',
		'service unavailable',
		'connection reset',
		'connection refused',
		'could not resolve host',
	];

	/**
	 * Transient error patterns matched against API response messages
	 *
	 * @var string[]
	 */
	protected const TRANSIENT_RESPONSE_PATTERNS = [
		'rate limit',
		'too many request',
		'throttl',
		'timeout',
		'timed out',
		'temporarily unavailable',
		'service unavailable',
	];

	protected Plugin $plugin;
	protected string $pluginId;

	protected Logger $logger;

	/**
	 * Validator ID - must be set by subclass
	 */
	protected string $id = '';

	/**
	 * Validator display name - must be set by subclass
	 */
	protected string $name = '';

	/**
	 * Validator priority (lower = earlier)
	 */
	protected int $priority = 100;

	/**
	 * Settings section/tab this validator belongs to
	 */
	protected ?string $section = null;

	/**
	 * Checklist/result section this validator reports under.
	 *
	 * Defaults to the execution section when not explicitly overridden.
	 */
	protected ?string $resultSection = null;

	/**
	 * Constructor
	 *
	 * @param Plugin $plugin Plugin instance
	 */
	public function __construct(Plugin $plugin)
	{
		$this->plugin = $plugin;
		$this->pluginId = $plugin->getPluginId();
		$this->logger = $plugin->getLogger();
	}

	/**
	 * Get validator identifier
	 *
	 * @return string
	 */
	public function getId(): string
	{
		return $this->id;
	}

	/**
	 * Get validator display name
	 *
	 * @return string
	 */
	public function getName(): string
	{
		return $this->name;
	}

	/**
	 * Get validator priority
	 *
	 * @return int
	 */
	public function getPriority(): int
	{
		return $this->priority;
	}

	/**
	 * Get settings section/tab this validator belongs to
	 *
	 * @return string|null
	 */
	public function getSection(): ?string
	{
		return $this->section;
	}

	/**
	 * Check if validator is enabled for given context
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool
	 */
	public function isEnabled(array $settings): bool
	{
		return true;
	}

	/**
	 * Create a pass result
	 *
	 * @param string $message Success message
	 * @param array<int, string> $issues  Optional informational issues
	 * @return ValidationResult Pass validation result
	 */
	protected function pass(string $message, array $issues = []): ValidationResult
	{
		return ValidationResult::pass(
			$this->id,
			$message,
			$issues,
			$this->priority,
			$this->getResultSection()
		);
	}

	/**
	 * Create a fail result
	 *
	 * @param string $message  Failure message
	 * @param array<int, string> $issues   List of specific issues
	 * @param string|null $solution Optional solution text
	 * @param string|null $linkUrl  Optional link URL
	 * @param string|null $linkText Optional link text
	 * @return ValidationResult Fail validation result
	 */
	protected function fail(
		string $message,
		array $issues = [],
		?string $solution = null,
		?string $linkUrl = null,
		?string $linkText = null
	): ValidationResult {
		return ValidationResult::fail(
			$this->id,
			$message,
			$issues,
			$solution,
			$linkUrl,
			$linkText,
			$this->priority,
			$this->getResultSection()
		);
	}

	/**
	 * Create a warning result
	 *
	 * @param string $message  Warning message
	 * @param array<int, string> $issues   List of specific issues
	 * @param string|null $solution Optional solution text
	 * @param string|null $linkUrl  Optional link URL
	 * @param string|null $linkText Optional link text
	 * @return ValidationResult Warning validation result
	 */
	protected function warning(
		string $message,
		array $issues = [],
		?string $solution = null,
		?string $linkUrl = null,
		?string $linkText = null
	): ValidationResult {
		return ValidationResult::warning(
			$this->id,
			$message,
			$issues,
			$solution,
			$linkUrl,
			$linkText,
			$this->priority,
			$this->getResultSection()
		);
	}

	/**
	 * Create an info result
	 *
	 * @param string $message Info message
	 * @param array<int, string> $issues  Optional informational items
	 * @return ValidationResult Info validation result
	 */
	protected function info(string $message, array $issues = []): ValidationResult
	{
		return ValidationResult::info(
			$this->id,
			$message,
			$issues,
			$this->priority,
			$this->getResultSection()
		);
	}

	/**
	 * Get the section used for emitted validation results.
	 *
	 * @return string|null
	 */
	protected function getResultSection(): ?string
	{
		return $this->resultSection ?? $this->section;
	}

	/**
	 * Translate a string
	 *
	 * @param string $text Text to translate
	 * @return string Translated text
	 */
	protected function __(string $text): string
	{
		return __($text, $this->pluginId);
	}

	/**
	 * Translate with sprintf
	 *
	 * @param string $format  Format string to translate
	 * @param bool|float|int|string|null ...$args Arguments for sprintf
	 * @return string Translated and formatted string
	 */
	protected function sprintf(string $format, ...$args): string
	{
		return sprintf(__($format, $this->pluginId), ...$args);
	}

	/**
	 * Get plugin instance
	 *
	 * @return Plugin Plugin instance
	 */
	protected function getPlugin(): Plugin
	{
		return $this->plugin;
	}

	/**
	 * Format a number for display, trimming trailing zeros
	 *
	 * @param float $value Number to format
	 * @return string Formatted number
	 */
	protected function formatNumber(float $value): string
	{
		return rtrim(rtrim(number_format($value, 2), '0'), '.');
	}

	/**
	 * Format a price amount for display
	 *
	 * @param float $amount Price amount to format
	 * @return string Formatted price string
	 */
	protected function formatPrice(float $amount): string
	{
		return html_entity_decode(strip_tags((string) wc_price($amount)));
	}

	/**
	 * Format duration in human-readable format
	 *
	 * @param int $seconds Duration in seconds
	 * @return string Formatted duration
	 */
	protected function formatDuration(int $seconds): string
	{
		if ($seconds < 60) {
			return $this->sprintf('%d seconds', $seconds);
		}

		if ($seconds < 3600) {
			$minutes = (int) ($seconds / 60);
			return $minutes === 1
				? $this->__('1 minute')
				: $this->sprintf('%d minutes', $minutes);
		}

		if ($seconds < 86400) {
			$hours = (int) ($seconds / 3600);
			return $hours === 1
				? $this->__('1 hour')
				: $this->sprintf('%d hours', $hours);
		}

		$days = (int) ($seconds / 86400);
		return $days === 1
			? $this->__('1 day')
			: $this->sprintf('%d days', $days);
	}

	/**
	 * Check if an exception represents a transient API error
	 *
	 * Transient errors include rate limits, timeouts, and server errors
	 * that do not indicate invalid credentials. When detected, validators
	 * should degrade gracefully (warning instead of fail).
	 *
	 * @param Throwable $exception The exception to check
	 * @return bool True if the error is transient (not a credential issue)
	 */
	protected function isTransientApiError(Throwable $exception): bool
	{
		$message = strtolower($exception->getMessage());
		$code = $exception->getCode();

		// HTTP 429 Too Many Requests
		if ($code === 429) {
			return true;
		}

		// Server errors (500, 502, 503, 504)
		if ($code >= 500 && $code <= 504) {
			return true;
		}

		foreach (static::TRANSIENT_ERROR_PATTERNS as $pattern) {
			if (strpos($message, $pattern) !== false) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if an API response indicates a transient error
	 *
	 * Checks response arrays for error messages that suggest
	 * rate limiting or temporary API unavailability.
	 *
	 * @param array<string, mixed> $response The API response array
	 * @return bool True if the response indicates a transient error
	 */
	protected function isTransientApiResponse(array $response): bool
	{
		$code = intval($response['code'] ?? 0);
		if ($code === 408 || $code === 425 || $code === 429) {
			return true;
		}

		if ($code >= 500 && $code <= 504) {
			return true;
		}

		$messages = $response['messages'] ?? [];
		if (!is_array($messages)) {
			$messages = [$messages];
		}

		foreach ($messages as $msg) {
			if (!is_string($msg)) {
				continue;
			}

			$lower = strtolower($msg);
			foreach (static::TRANSIENT_RESPONSE_PATTERNS as $pattern) {
				if (strpos($lower, $pattern) !== false) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Extract string messages from an API response.
	 *
	 * @param array<string, mixed> $response The API response array
	 * @return array<int, string> Normalized response messages
	 */
	protected function getApiResponseMessages(array $response): array
	{
		$messages = $response['messages'] ?? [];
		if (!is_array($messages)) {
			$messages = [$messages];
		}

		$messages = array_values(array_filter($messages, 'is_string'));

		return array_values(array_unique(array_filter($messages, static function (string $message): bool {
			return $message !== '';
		})));
	}

	/**
	 * Resolve sandbox mode using the adapter feature set.
	 *
	 * Carriers without sandbox support must always be treated as live mode,
	 * even if a stale sandbox setting exists in saved data.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True when sandbox mode is active and supported
	 */
	protected function isSandboxEnabledForSettings(array $settings): bool
	{
		$isSandbox = filter_var($settings['sandbox'] ?? null, FILTER_VALIDATE_BOOLEAN);
		if (!$isSandbox) {
			return false;
		}

		$adapter = $this->plugin->getAdapter();
		if ($adapter !== null && !$adapter->getFeatures()->hasSandboxFeature()) {
			return false;
		}

		return true;
	}

	/**
	 * Validate required address fields and return list of missing field issues
	 *
	 * @param array<string, mixed> $address Address data array
	 * @return array<int, string> List of validation issues
	 */
	protected function validateAddressFields(array $address): array
	{
		$issues = [];

		if (empty($address['name']) && empty($address['company'])) {
			$issues[] = $this->__('Name or Company is required');
		}

		if (empty($address['phone'])) {
			$issues[] = $this->__('Phone is required');
		}

		if (empty($address['country'])) {
			$issues[] = $this->__('Country is required');
		}

		if (empty($address['city'])) {
			$issues[] = $this->__('City is required');
		}

		if (empty($address['postcode'])) {
			$issues[] = $this->__('Zip / Postal Code is required');
		}

		if (empty($address['address'])) {
			$issues[] = $this->__('Address is required');
		}

		return $issues;
	}
}
