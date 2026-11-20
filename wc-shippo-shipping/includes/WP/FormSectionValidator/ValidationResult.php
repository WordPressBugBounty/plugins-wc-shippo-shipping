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

use JsonSerializable;

/**
 * Unified validation result
 *
 * Used for both save-time validation and setup checklist display.
 * Provides consistent structure for all validation contexts.
 */
class ValidationResult implements JsonSerializable
{
	public const STATUS_PASS = 'pass';
	public const STATUS_FAIL = 'fail';
	public const STATUS_WARNING = 'warning';
	public const STATUS_INFO = 'info';
	public const STATUS_PENDING = 'pending';

	/**
	 * Validator identifier (e.g., 'origin_address', 'api_credentials')
	 */
	protected string $id;

	/**
	 * Validation status: pass, fail, warning, info
	 */
	protected string $status;

	/**
	 * Summary message (e.g., "Origin address configured", "Origin address incomplete")
	 */
	protected string $message;

	/**
	 * Detailed issues/errors (e.g., ["Name is required", "Phone is required"])
	 *
	 * @var string[]
	 */
	protected array $issues;

	/**
	 * Solution text explaining how to fix the issue
	 */
	protected ?string $solution;

	/**
	 * URL to settings section for fixing the issue
	 */
	protected ?string $linkUrl;

	/**
	 * Link text for the action button
	 */
	protected ?string $linkText;

	/**
	 * Priority/order for wizard flow (lower = earlier)
	 */
	protected int $priority;

	/**
	 * Tab/section this validator belongs to
	 */
	protected ?string $section;

	/**
	 * Create a pass result
	 *
	 * @param string      $id
	 * @param string      $message
	 * @param string[]    $issues
	 * @param int         $priority
	 * @param string|null $section
	 * @return self
	 */
	public static function pass(
		string $id,
		string $message,
		array $issues = [],
		int $priority = 100,
		?string $section = null
	): self {
		return new self($id, self::STATUS_PASS, $message, $issues, null, null, null, $priority, $section);
	}

	/**
	 * Create a fail result
	 *
	 * @param string      $id
	 * @param string      $message
	 * @param string[]    $issues
	 * @param string|null $solution
	 * @param string|null $linkUrl
	 * @param string|null $linkText
	 * @param int         $priority
	 * @param string|null $section
	 * @return self
	 */
	public static function fail(
		string $id,
		string $message,
		array $issues = [],
		?string $solution = null,
		?string $linkUrl = null,
		?string $linkText = null,
		int $priority = 100,
		?string $section = null
	): self {
		return new self($id, self::STATUS_FAIL, $message, $issues, $solution, $linkUrl, $linkText, $priority, $section);
	}

	/**
	 * Create a warning result
	 *
	 * @param string      $id
	 * @param string      $message
	 * @param string[]    $issues
	 * @param string|null $solution
	 * @param string|null $linkUrl
	 * @param string|null $linkText
	 * @param int         $priority
	 * @param string|null $section
	 * @return self
	 */
	public static function warning(
		string $id,
		string $message,
		array $issues = [],
		?string $solution = null,
		?string $linkUrl = null,
		?string $linkText = null,
		int $priority = 100,
		?string $section = null
	): self {
		return new self($id, self::STATUS_WARNING, $message, $issues, $solution, $linkUrl, $linkText, $priority, $section);
	}

	/**
	 * Create an info result
	 *
	 * @param string      $id
	 * @param string      $message
	 * @param string[]    $issues
	 * @param int         $priority
	 * @param string|null $section
	 * @return self
	 */
	public static function info(
		string $id,
		string $message,
		array $issues = [],
		int $priority = 100,
		?string $section = null
	): self {
		return new self($id, self::STATUS_INFO, $message, $issues, null, null, null, $priority, $section);
	}

	/**
	 * Constructor
	 *
	 * @param string      $id
	 * @param string      $status
	 * @param string      $message
	 * @param string[]    $issues
	 * @param string|null $solution
	 * @param string|null $linkUrl
	 * @param string|null $linkText
	 * @param int         $priority
	 * @param string|null $section
	 */
	public function __construct(
		string $id,
		string $status,
		string $message,
		array $issues = [],
		?string $solution = null,
		?string $linkUrl = null,
		?string $linkText = null,
		int $priority = 100,
		?string $section = null
	) {
		$this->id = $id;
		$this->status = $status;
		$this->message = $message;
		$this->issues = $issues;
		$this->solution = $solution;
		$this->linkUrl = $linkUrl;
		$this->linkText = $linkText;
		$this->priority = $priority;
		$this->section = $section;
	}

	/**
	 * Check if result has errors (fail status)
	 *
	 * @return bool
	 */
	public function hasErrors(): bool
	{
		return $this->status === self::STATUS_FAIL;
	}

	/**
	 * Check if result has issues (warnings or errors)
	 *
	 * @return bool
	 */
	public function hasIssues(): bool
	{
		return !empty($this->issues) || in_array($this->status, [self::STATUS_FAIL, self::STATUS_WARNING], true);
	}

	/**
	 * Check if validation passed
	 *
	 * @return bool
	 */
	public function isPassed(): bool
	{
		return $this->status === self::STATUS_PASS;
	}

	/**
	 * Get error strings for compatibility
	 *
	 * Returns issues array for display as admin notices on save
	 *
	 * @return string[]
	 */
	public function getErrorStrings(): array
	{
		if (!$this->hasErrors()) {
			return [];
		}

		return $this->issues;
	}

	/**
	 * Convert to array for JSON/API responses
	 *
	 * @return array
	 */
	public function toArray(): array
	{
		$result = [
			'id' => $this->id,
			'status' => $this->status,
			'message' => $this->message,
		];

		if (!empty($this->issues)) {
			$result['issues'] = $this->issues;
		}

		if ($this->solution !== null) {
			$result['solution'] = $this->solution;
		}

		if ($this->linkUrl !== null && $this->linkText !== null) {
			$result['link'] = [
				'url' => $this->linkUrl,
				'text' => $this->linkText,
			];
		}

		if ($this->section !== null) {
			$result['section'] = $this->section;
		}

		return $result;
	}

	/**
	 * JsonSerializable implementation for frontend-compatible format
	 *
	 * Returns format:
	 * - status: pass|fail|warning|info
	 * - message: summary text
	 * - details: {issues: [], solution: string, link: {url, text}}
	 * - section: section identifier for aggregation
	 *
	 * @return array
	 */
	public function jsonSerialize(): array
	{
		$details = null;

		if (!empty($this->issues)) {
			$details['issues'] = $this->issues;
		}

		if ($this->solution !== null) {
			$details['solution'] = $this->solution;
		}

		if ($this->linkUrl !== null && $this->linkText !== null) {
			$details['link'] = [
				'url' => $this->linkUrl,
				'text' => $this->linkText,
			];
		}

		$result = [
			'status' => $this->status,
			'message' => $this->message,
			'details' => $details,
		];

		if ($this->section !== null) {
			$result['section'] = $this->section;
		}

		return $result;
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
	 * Get validation status
	 *
	 * @return string
	 */
	public function getStatus(): string
	{
		return $this->status;
	}

	/**
	 * Get summary message
	 *
	 * @return string
	 */
	public function getMessage(): string
	{
		return $this->message;
	}

	/**
	 * Get detailed issues
	 *
	 * @return string[]
	 */
	public function getIssues(): array
	{
		return $this->issues;
	}

	/**
	 * Get solution text
	 *
	 * @return string|null
	 */
	public function getSolution(): ?string
	{
		return $this->solution;
	}

	/**
	 * Get link URL
	 *
	 * @return string|null
	 */
	public function getLinkUrl(): ?string
	{
		return $this->linkUrl;
	}

	/**
	 * Get link text
	 *
	 * @return string|null
	 */
	public function getLinkText(): ?string
	{
		return $this->linkText;
	}

	/**
	 * Get priority
	 *
	 * @return int
	 */
	public function getPriority(): int
	{
		return $this->priority;
	}

	/**
	 * Get section
	 *
	 * @return string|null
	 */
	public function getSection(): ?string
	{
		return $this->section;
	}
}
