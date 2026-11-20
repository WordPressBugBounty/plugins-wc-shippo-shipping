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

namespace OneTeamSoftware\WP\FormSectionValidator;

/**
 * Abstract base validator
 *
 * Provides common functionality for all validators including
 * result creation helpers and common validator functionality.
 */
abstract class AbstractValidator
{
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
	 * Current settings
	 *
	 * @var mixed[]
	 */
	protected array $settings;

	/**
	 * Constructor
	 *
	 * @param string  $id       Validator/plugin identifier
	 * @param mixed[] $settings Current settings
	 */
	public function __construct(string $id, array $settings = [])
	{
		$this->id = $id;
		$this->settings = $settings;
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
	 * @param array $settings Current settings
	 * @return bool
	 */
	public function isEnabled(array $settings): bool
	{
		return true;
	}

	/**
	 * Get settings
	 *
	 * @return mixed[]
	 */
	public function getSettings(): array
	{
		return $this->settings;
	}

	/**
	 * Set settings
	 *
	 * @param mixed[] $settings
	 * @return void
	 */
	public function setSettings(array $settings): void
	{
		$this->settings = $settings;
	}

	/**
	 * Get validation result structure
	 *
	 * @param string     $status  One of: pass, fail, warning, info, pending
	 * @param string     $message User-facing message
	 * @param array|null $details Optional details (issues, solutions, etc.)
	 * @return array{status: string, message: string, details: array|null}
	 */
	protected function getResult(string $status, string $message, ?array $details = null): array
	{
		return [
			'status' => $status,
			'message' => $message,
			'details' => $details,
		];
	}

	/**
	 * Get failure result with solution
	 *
	 * @param string      $message  Error message
	 * @param string      $solution Solution to fix the issue
	 * @param string|null $linkUrl  Optional URL to settings page
	 * @param string|null $linkText Optional link text
	 * @return array{status: string, message: string, details: array}
	 */
	protected function getFailureResult(string $message, string $solution, ?string $linkUrl = null, ?string $linkText = null): array
	{
		$details = [
			'solution' => $solution,
		];

		if ($linkUrl && $linkText) {
			$details['link'] = [
				'url' => $linkUrl,
				'text' => $linkText,
			];
		}

		return $this->getResult(ValidationResult::STATUS_FAIL, $message, $details);
	}

	/**
	 * Get warning result with details
	 *
	 * @param string $message Warning message
	 * @param array $issues  List of specific issues detected
	 * @return array{status: string, message: string, details: array}
	 */
	protected function getWarningResult(string $message, array $issues = []): array
	{
		return $this->getResult(ValidationResult::STATUS_WARNING, $message, [
			'issues' => $issues,
		]);
	}

	/**
	 * Get info result
	 *
	 * @param string $message Info message
	 * @return array{status: string, message: string, details: array|null}
	 */
	protected function getInfoResult(string $message): array
	{
		return $this->getResult(ValidationResult::STATUS_INFO, $message);
	}

	/**
	 * Get pass result
	 *
	 * @param string $message Success message
	 * @return array{status: string, message: string, details: array|null}
	 */
	protected function getPassResult(string $message = ''): array
	{
		if (empty($message)) {
			$message = 'Valid';
		}

		return $this->getResult(ValidationResult::STATUS_PASS, $message);
	}

	/**
	 * Get pending result (not yet tested)
	 *
	 * @param string $message Pending message
	 * @return array{status: string, message: string, details: array|null}
	 */
	protected function getPendingResult(string $message = ''): array
	{
		if (empty($message)) {
			$message = 'Not tested yet';
		}

		return $this->getResult(ValidationResult::STATUS_PENDING, $message);
	}

	/**
	 * Check if a checkbox value is considered enabled/true
	 *
	 * WordPress/WooCommerce stores checkbox values as 'yes'/'no', but when reading
	 * from form POST data the value is typically '1' or 'on'.
	 *
	 * @param mixed $value The checkbox value to check
	 * @return bool True if the value represents an enabled checkbox
	 */
	protected function isCheckboxEnabled($value): bool
	{
		if ($value === null) {
			return false;
		}

		return in_array($value, ['yes', '1', 'true', 'on', true, 1], true);
	}
}
