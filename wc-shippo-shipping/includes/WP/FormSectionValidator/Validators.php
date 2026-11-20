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
 * Unified validators registry
 *
 * Collects and runs all validators. Provides methods for both
 * save-time validation (error strings) and checklist display (full results).
 */
class Validators
{
	/**
	 * @var ValidatorInterface[]
	 */
	protected array $validators = [];

	/**
	 * Cached sorted validators
	 *
	 * @var ValidatorInterface[]|null
	 */
	private ?array $sorted = null;

	/**
	 * Add a validator to the registry
	 *
	 * @param ValidatorInterface $validator
	 * @return void
	 */
	public function add(ValidatorInterface $validator): void
	{
		$this->validators[$validator->getId()] = $validator;
		$this->sorted = null;
	}

	/**
	 * Remove a validator by ID
	 *
	 * @param string $id
	 * @return void
	 */
	public function remove(string $id): void
	{
		unset($this->validators[$id]);
		$this->sorted = null;
	}

	/**
	 * Check if a validator exists
	 *
	 * @param string $id
	 * @return bool
	 */
	public function has(string $id): bool
	{
		return isset($this->validators[$id]);
	}

	/**
	 * Get a validator by ID
	 *
	 * @param string $id
	 * @return ValidatorInterface|null
	 */
	public function get(string $id): ?ValidatorInterface
	{
		return $this->validators[$id] ?? null;
	}

	/**
	 * Get all validators sorted by priority
	 *
	 * @return ValidatorInterface[]
	 */
	public function getAll(): array
	{
		if ($this->sorted === null) {
			$this->sorted = $this->validators;
			uasort($this->sorted, fn($a, $b) => $a->getPriority() <=> $b->getPriority());
		}

		return $this->sorted;
	}

	/**
	 * Get validators for a specific section
	 *
	 * @param string $section
	 * @return ValidatorInterface[]
	 */
	public function getBySection(string $section): array
	{
		return array_filter(
			$this->getAll(),
			fn($v) => $v->getSection() === $section
		);
	}

	/**
	 * Validate all settings
	 *
	 * Returns all validation results, sorted by priority.
	 * Used for checklist display.
	 *
	 * @param array $settings
	 * @return ValidationResult[]
	 */
	public function validate(array $settings): array
	{
		$results = [];

		foreach ($this->getAll() as $validator) {
			if ($validator->isEnabled($settings)) {
				$results[$validator->getId()] = $validator->validate($settings);
			}
		}

		return $results;
	}

	/**
	 * Validate specific validators by ID
	 *
	 * @param array $settings
	 * @param array $validatorIds
	 * @return ValidationResult[]
	 */
	public function validateOnly(array $settings, array $validatorIds): array
	{
		$results = [];

		foreach ($validatorIds as $id) {
			$validator = $this->get($id);
			if ($validator !== null && $validator->isEnabled($settings)) {
				$results[$id] = $validator->validate($settings);
			}
		}

		return $results;
	}

	/**
	 * Validate only validators whose ID or section matches the allowed identifiers
	 *
	 * Used to scope validation to specific form sections (e.g., on zone instance pages
	 * where only a subset of sections are present).
	 *
	 * @param array $settings
	 * @param array $allowedIdentifiers Array of validator IDs and/or section names to match
	 * @return ValidationResult[]
	 */
	public function validateForItems(array $settings, array $allowedIdentifiers): array
	{
		$results = [];
		$allowed = array_flip($allowedIdentifiers);

		foreach ($this->getAll() as $validator) {
			if (!$validator->isEnabled($settings)) {
				continue;
			}

			if (isset($allowed[$validator->getId()]) || isset($allowed[$validator->getSection()])) {
				$results[$validator->getId()] = $validator->validate($settings);
			}
		}

		return $results;
	}

	/**
	 * Validate a section
	 *
	 * @param array $settings
	 * @param string $section
	 * @return ValidationResult[]
	 */
	public function validateSection(array $settings, string $section): array
	{
		$results = [];

		foreach ($this->getBySection($section) as $validator) {
			if ($validator->isEnabled($settings)) {
				$results[$validator->getId()] = $validator->validate($settings);
			}
		}

		return $results;
	}

	/**
	 * Get error strings for compatibility
	 *
	 * Returns only error messages from validators with fail status.
	 * Used for save-time validation display.
	 *
	 * @param array $settings
	 * @return string[]
	 */
	public function getErrors(array $settings): array
	{
		$errors = [];

		foreach ($this->validate($settings) as $result) {
			$errors = array_merge($errors, $result->getErrorStrings());
		}

		return $errors;
	}

	/**
	 * Get errors for a specific section
	 *
	 * @param array $settings
	 * @param string $section
	 * @return string[]
	 */
	public function getSectionErrors(array $settings, string $section): array
	{
		$errors = [];

		foreach ($this->validateSection($settings, $section) as $result) {
			$errors = array_merge($errors, $result->getErrorStrings());
		}

		return $errors;
	}

	/**
	 * Check if all validators pass
	 *
	 * @param array $settings
	 * @return bool
	 */
	public function isValid(array $settings): bool
	{
		foreach ($this->validate($settings) as $result) {
			if ($result->hasErrors()) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Check if a section is valid (all validators pass)
	 *
	 * @param array $settings
	 * @param string $section
	 * @return bool
	 */
	public function isSectionValid(array $settings, string $section): bool
	{
		foreach ($this->validateSection($settings, $section) as $result) {
			if ($result->hasErrors()) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Get validation summary for checklist
	 *
	 * Returns array suitable for JSON response with all results.
	 *
	 * @param array $settings
	 * @return array
	 */
	public function getChecklistResults(array $settings): array
	{
		$results = [];

		foreach ($this->validate($settings) as $id => $result) {
			$results[$id] = $result->toArray();
		}

		return $results;
	}

	/**
	 * Get overall status
	 *
	 * Returns 'pass' if all pass, 'warning' if any warnings, 'fail' if any failures.
	 *
	 * @param array $settings
	 * @return string
	 */
	public function getOverallStatus(array $settings): string
	{
		$status = ValidationResult::STATUS_PASS;

		foreach ($this->validate($settings) as $result) {
			if ($result->getStatus() === ValidationResult::STATUS_FAIL) {
				return ValidationResult::STATUS_FAIL;
			}
			if ($result->getStatus() === ValidationResult::STATUS_WARNING) {
				$status = ValidationResult::STATUS_WARNING;
			}
		}

		return $status;
	}

	/**
	 * Get pass/total counts
	 *
	 * @param array $settings
	 * @return array{passed: int, total: int}
	 */
	public function getCounts(array $settings): array
	{
		$results = $this->validate($settings);
		$passed = 0;

		foreach ($results as $result) {
			if ($result->isPassed()) {
				$passed++;
			}
		}

		return [
			'passed' => $passed,
			'total' => count($results),
		];
	}
}
