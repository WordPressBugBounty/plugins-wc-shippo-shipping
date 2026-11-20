<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\CLI;

use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;
use Throwable;
use WP_CLI;

/**
 * Runs setup validators and displays results.
 *
 * Gets validators from the plugin's ValidatorsFactory, runs each one,
 * and displays Validator name, Status (PASS/WARN/FAIL), and Message.
 * Exit code 1 if any validator reports FAIL.
 *
 * ## OPTIONS
 *
 * [--format=<format>]
 * : Output format.
 * ---
 * default: table
 * options:
 *   - table
 *   - csv
 *   - json
 *   - yaml
 *   - count
 * ---
 *
 * ## EXAMPLES
 *
 *     # Run all validators
 *     wp wc-shippo-shipping validate
 *
 *     # Run validators with JSON output
 *     wp wc-shippo-shipping validate --format=json
 */
class ValidateCommand extends AbstractCommand
{
	/**
	 * Run all setup validators and display results.
	 *
	 * @param array<int, string> $args      positional arguments
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	public function __invoke(array $args, array $assocArgs): void
	{
		$format = $this->resolveFormat($assocArgs, self::SUPPORTED_FORMATS);
		$settings = $this->plugin->getSettings();

		$validatorsFactory = $this->plugin->getValidatorsFactory();
		$validators = $validatorsFactory->createValidatorsForSetupValidation();

		$rows = [];
		$failedValidators = [];

		foreach ($validators->getAll() as $validator) {
			if (!$validator->isEnabled($settings)) {
				continue;
			}

			try {
				$result = $validator->validate($settings);
			} catch (Throwable $throwable) {
				$result = new ValidationResult(
					$validator->getName(),
					ValidationResult::STATUS_FAIL,
					sprintf('Validator threw an exception: %s', $throwable->getMessage())
				);
			}

			$statusDisplay = $this->statusToDisplay($result->getStatus());

			$rows[] = [
				'validator' => $validator->getName(),
				'status' => $statusDisplay,
				'message' => $result->getMessage(),
			];

			if ($result->getStatus() === ValidationResult::STATUS_FAIL) {
				$failedValidators[] = $validator->getName();
			}
		}

		$this->outputRecords($rows, ['validator', 'status', 'message'], $format);

		if (empty($failedValidators)) {
			return;
		}

		// In a machine-readable format the rows already carry the FAIL status, so
		// halt with a nonzero exit code without printing a non-record prose line
		// to stderr (which would corrupt the structured output stream).
		if ($format !== 'table') {
			WP_CLI::halt(1);
			return;
		}

		WP_CLI::error(sprintf(
			'%d validator(s) reported FAIL: %s.',
			count($failedValidators),
			implode(', ', $failedValidators)
		));
	}

	/**
	 * Convert a validation status to a display-friendly string.
	 *
	 * @param string $status
	 * @return string
	 */
	protected function statusToDisplay(string $status): string
	{
		$map = [
			ValidationResult::STATUS_PASS => 'PASS',
			ValidationResult::STATUS_FAIL => 'FAIL',
			ValidationResult::STATUS_WARNING => 'WARN',
			ValidationResult::STATUS_INFO => 'INFO',
			ValidationResult::STATUS_PENDING => 'PENDING',
		];

		return $map[$status] ?? strtoupper($status);
	}
}
