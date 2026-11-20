<?php

/**
 * Reads the carrier's value glossaries.
 *
 * Owns both the list of glossary types and the mapping from a type to the
 * adapter accessor that returns it, so the CLI glossary command and the
 * list-glossary ability cannot disagree about which types exist. Returns data
 * and never touches WP_CLI: an unknown type is an empty result plus a reason,
 * which the caller renders however it renders errors.
 *
 * @package OneTeamSoftware\WC\Shipping\Service
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Service;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;
use OneTeamSoftware\WC\Shipping\Plugin;
use Throwable;

defined('ABSPATH') || exit;

class GlossaryService
{
	/**
	 * Glossary type => the TypesInterface accessor that returns it.
	 *
	 * A single map rather than a switch: adding a glossary here makes it
	 * available to the CLI and to MCP at once, and getSupportedTypes() cannot
	 * drift from what fetchEntries() can actually resolve.
	 *
	 * @var array<string, string>
	 */
	private const TYPE_ACCESSORS = [
		'signature-types' => 'getSignatureTypes',
		'cod-methods' => 'getCodMethods',
		'currencies' => 'getCurrencies',
		'label-formats' => 'getLabelFormats',
		'package-types' => 'getPackageTypes',
		'content-types' => 'getContentTypes',
		'weight-units' => 'getWeightUnits',
		'dimension-units' => 'getDimensionUnits',
		'carriers' => 'getCarriers',
		'statuses' => 'getStatuses',
		'order-statuses' => 'getOrderStatuses',
		'completed-statuses' => 'getCompletedStatuses',
		'stores' => 'getStores',
		'warehouses' => 'getWarehouses',
	];

	/**
	 * The carrier plugin whose adapter supplies the glossaries.
	 */
	private Plugin $plugin;

	/**
	 * @param Plugin $plugin The carrier plugin instance.
	 */
	public function __construct(Plugin $plugin)
	{
		$this->plugin = $plugin;
	}

	/**
	 * Every glossary type this carrier can report.
	 *
	 * @return array<int, string>
	 */
	public function getSupportedTypes(): array
	{
		return array_keys(self::TYPE_ACCESSORS);
	}

	/**
	 * Whether the given glossary type is one this carrier reports.
	 *
	 * @param string $glossaryType
	 * @return bool
	 */
	public function isSupportedType(string $glossaryType): bool
	{
		return isset(self::TYPE_ACCESSORS[$glossaryType]);
	}

	/**
	 * Entries for one glossary type.
	 *
	 * @param TypesInterface $types        The adapter's type collections.
	 * @param string $glossaryType Type key, e.g. signature-types.
	 * @return array<string, string>
	 */
	public function fetchEntries(TypesInterface $types, string $glossaryType): array
	{
		if (!$this->isSupportedType($glossaryType)) {
			return [];
		}

		$accessor = [$types, self::TYPE_ACCESSORS[$glossaryType]];
		if (!is_callable($accessor)) {
			return [];
		}

		try {
			return $accessor()->toArray();
		} catch (Throwable $throwable) {
			return [];
		}
	}

	/**
	 * Every glossary the carrier reports, keyed by type.
	 *
	 * @param TypesInterface $types The adapter's type collections.
	 * @return array<string, array<string, string>>
	 */
	public function fetchAllGlossaries(TypesInterface $types): array
	{
		$glossaries = [];
		foreach ($this->getSupportedTypes() as $glossaryType) {
			$glossaries[$glossaryType] = $this->fetchEntries($types, $glossaryType);
		}

		return $glossaries;
	}

	/**
	 * The adapter's type collections, or null when no adapter is loaded.
	 *
	 * @return TypesInterface|null
	 */
	public function getTypes(): ?TypesInterface
	{
		$adapter = $this->plugin->getAdapter();
		if ($adapter === null) {
			return null;
		}

		return $adapter->getTypes();
	}
}
