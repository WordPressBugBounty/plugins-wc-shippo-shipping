<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\CLI;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;
use OneTeamSoftware\WC\Shipping\Plugin;
use OneTeamSoftware\WC\Shipping\Service\GlossaryService;
use WP_CLI;

/**
 * Lists carrier VALUE glossaries (signature types, COD methods, currencies,
 * label formats, package types, content types, weight units, dimension units,
 * carriers, statuses, order statuses, completed statuses, stores, warehouses)
 * from the adapter's static Types catalog.
 *
 * Lets the e2e test harness discover each carrier's valid enum values at
 * runtime instead of hardcoding carrier-specific values.
 *
 * ## OPTIONS
 *
 * [<type>]
 * : Glossary type to list. Omit to list every supported glossary at once.
 * ---
 * options:
 *   - signature-types
 *   - cod-methods
 *   - currencies
 *   - label-formats
 *   - package-types
 *   - content-types
 *   - weight-units
 *   - dimension-units
 *   - carriers
 *   - statuses
 *   - order-statuses
 *   - completed-statuses
 *   - stores
 *   - warehouses
 * ---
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
 *     # List every supported glossary
 *     wp wc-shippo-shipping glossary
 *
 *     # List only the signature types as JSON
 *     wp wc-shippo-shipping glossary signature-types --format=json
 */
class GlossaryCommand extends AbstractCommand
{
	/**
	 * Reads the glossaries; this command only formats them.
	 */
	private GlossaryService $glossaryService;

	/**
	 * @param Plugin $plugin The carrier plugin instance.
	 */
	public function __construct(Plugin $plugin)
	{
		parent::__construct($plugin);

		$this->glossaryService = new GlossaryService($plugin);
	}

	/**
	 * List carrier VALUE glossaries.
	 *
	 * @param array<int, string> $args      positional arguments
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	public function __invoke(array $args, array $assocArgs): void
	{
		$format = $this->resolveFormat($assocArgs, self::SUPPORTED_FORMATS);
		$requestedGlossaryType = $args[0] ?? null;

		if ($requestedGlossaryType !== null && !$this->glossaryService->isSupportedType($requestedGlossaryType)) {
			WP_CLI::error(sprintf(
				"Unknown glossary type '%s'. Supported: %s",
				$requestedGlossaryType,
				implode(', ', $this->glossaryService->getSupportedTypes())
			));
			return;
		}

		$adapter = $this->plugin->getAdapter();
		if ($adapter === null) {
			WP_CLI::error('Carrier adapter is not available — check API credentials.');
			return;
		}

		$types = $adapter->getTypes();

		if ($requestedGlossaryType !== null) {
			$this->outputSingleGlossary($types, $requestedGlossaryType, $format);
			return;
		}

		$this->outputAllGlossaries($types, $format);
	}

	/**
	 * Output a single glossary as key/value rows.
	 *
	 * @param TypesInterface $types              carrier types catalog
	 * @param string $glossaryType requested glossary type
	 * @param string $format       one of self::SUPPORTED_FORMATS
	 * @return void
	 */
	protected function outputSingleGlossary(TypesInterface $types, string $glossaryType, string $format): void
	{
		$glossaryEntries = $this->glossaryService->fetchEntries($types, $glossaryType);

		if (empty($glossaryEntries)) {
			WP_CLI::warning(sprintf('No entries found for glossary "%s".', $glossaryType));
		}

		$rows = [];
		foreach ($glossaryEntries as $key => $value) {
			$rows[] = [
				'key' => (string) $key,
				'value' => (string) $value,
			];
		}

		$this->outputRecords($rows, ['key', 'value'], $format);
	}

	/**
	 * Output every supported glossary combined into one record set.
	 *
	 * @param TypesInterface $types  carrier types catalog
	 * @param string $format one of self::SUPPORTED_FORMATS
	 * @return void
	 */
	protected function outputAllGlossaries(TypesInterface $types, string $format): void
	{
		$rows = [];

		foreach ($this->glossaryService->getSupportedTypes() as $glossaryType) {
			$glossaryEntries = $this->glossaryService->fetchEntries($types, $glossaryType);

			foreach ($glossaryEntries as $key => $value) {
				$rows[] = [
					'glossary' => $glossaryType,
					'key' => (string) $key,
					'value' => (string) $value,
				];
			}
		}

		if (empty($rows)) {
			WP_CLI::warning('No entries found in any glossary.');
		}

		$this->outputRecords($rows, ['glossary', 'key', 'value'], $format);
	}
}
