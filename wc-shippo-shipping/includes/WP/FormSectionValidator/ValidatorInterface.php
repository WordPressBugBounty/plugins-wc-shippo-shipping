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
 * Unified validator interface
 *
 * All validators implement this interface.
 * Returns ValidationResult for consistent handling across all contexts.
 */
interface ValidatorInterface
{
	/**
	 * Get validator identifier
	 *
	 * Used to identify this validator in results and for enabling/disabling.
	 * Examples: 'origin_address', 'api_credentials', 'boxes_configured'
	 *
	 * @return string
	 */
	public function getId(): string;

	/**
	 * Get validator display name
	 *
	 * Human-readable name for UI display.
	 * Examples: 'From Address', 'API Credentials', 'Shipping Boxes'
	 *
	 * @return string
	 */
	public function getName(): string;

	/**
	 * Get validator priority
	 *
	 * Lower numbers run first. Used for wizard flow ordering.
	 *
	 * @return int
	 */
	public function getPriority(): int;

	/**
	 * Get settings section/tab this validator belongs to
	 *
	 * Used to group validators by settings tab.
	 * Examples: 'integration', 'origin', 'boxes', 'services'
	 *
	 * @return string|null
	 */
	public function getSection(): ?string;

	/**
	 * Check if validator is enabled for given context
	 *
	 * Some validators only apply in certain contexts (e.g., PRO-only,
	 * only when certain features are enabled).
	 *
	 * @param array $settings Current settings
	 * @return bool
	 */
	public function isEnabled(array $settings): bool;

	/**
	 * Validate settings
	 *
	 * Returns a ValidationResult with status, message, and detailed issues.
	 * Used for both save-time validation and checklist display.
	 *
	 * @param array $settings Settings to validate
	 * @return ValidationResult
	 */
	public function validate(array $settings): ValidationResult;
}
