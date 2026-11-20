<?php

/**
 * Audits how ready the catalog is for shipping.
 *
 * Counts physical products and how many carry a weight and full dimensions,
 * which is what both the CLI audit and the list-products MCP ability report.
 * The remaining product commands (stats, fit-box, orders) stay in the CLI:
 * nothing else consumes them.
 *
 * Never touches WP_CLI: the CLI renders the failure, the ability returns it
 * as data, and a service that printed would be a fatal error over HTTP.
 *
 * @package OneTeamSoftware\WC\Shipping\Service
 */

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\Service;

use OneTeamSoftware\WC\Shipping\Plugin;
use OneTeamSoftware\WC\Shipping\ShippableProductQueryBuilder;
use Throwable;

defined('ABSPATH') || exit;

// Every interpolated fragment in this file comes from ShippableProductQueryBuilder
// (table names, hardcoded meta keys, JOIN/WHERE clauses) and never carries request
// data. Per-line ignores are impossible inside the multi-line SQL strings.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

class ProductAuditService
{
	/**
	 * Default maximum products included in detailed audit lists.
	 *
	 * @var int
	 */
	private const DEFAULT_DETAILED_LIMIT = 500;

	/**
	 * The carrier plugin whose store units the audit reports in.
	 */
	private Plugin $plugin;

	/**
	 * Builds the shared shippable-product SQL fragments.
	 */
	private ShippableProductQueryBuilder $queryBuilder;

	/**
	 * @param Plugin $plugin The carrier plugin instance.
	 */
	public function __construct(Plugin $plugin)
	{
		$this->plugin = $plugin;
		$this->queryBuilder = new ShippableProductQueryBuilder();
	}

	/**
	 * Compute the structured audit output, re-used by the MCP integration.
	 *
	 * Returns the same shape runAudit() caches/renders. A failure is returned
	 * as data -- an 'error' key alongside nothing else -- rather than raised,
	 * and rather than printed: this service is also called over HTTP by the
	 * MCP endpoint, where WP_CLI does not exist and calling it is a fatal
	 * "Class WP_CLI not found". The CLI turns the returned error into
	 * WP_CLI::error() at its own boundary; the ability returns it as the
	 * declared 'error' string.
	 *
	 * @param bool $detailed Include per-section product lists.
	 * @param int  $limit    Maximum detailed rows per section (0 = unlimited).
	 * @return array<string, mixed> Structured audit data, or ['error' => ...] on failure.
	 */
	public function executeAudit(bool $detailed = false, int $limit = self::DEFAULT_DETAILED_LIMIT): array
	{
		try {
			global $wpdb;

			$units = $this->getStoreUnits();
			$weightUnit = $units['weight'];
			$dimensionUnit = $units['dimension'];

			$digitalFlagsJoin = $this->queryBuilder->getDigitalFlagsJoin();
			$shippableWhere = $this->queryBuilder->getShippableProductWhere();

			// Total physical products
			$totalProducts = (int) $wpdb->get_var(
				"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
				{$digitalFlagsJoin}
				WHERE {$shippableWhere}"
			);

			if ($totalProducts === 0) {
				return $this->buildAuditOutput($weightUnit, $dimensionUnit, 0, 0, 0, null, null);
			}

			// Products with weight (considering parent fallback for variations)
			$weightJoins = $this->queryBuilder->buildMetaJoins(['weight' => '_weight']);
			$weightCoalesce = $this->queryBuilder->coalesceWithFallback('pm_weight', 'parent_weight');
			$productsWithWeight = (int) $wpdb->get_var(
				"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
				{$weightJoins}
				{$digitalFlagsJoin}
				WHERE {$shippableWhere}
				AND ({$weightCoalesce} IS NOT NULL)"
			);

			// Products with all three dimensions (considering parent fallback)
			$dimensionJoins = $this->queryBuilder->buildMetaJoins(['length' => '_length', 'width' => '_width', 'height' => '_height']);
			$lengthCoalesce = $this->queryBuilder->coalesceWithFallback('pm_length', 'parent_length');
			$widthCoalesce = $this->queryBuilder->coalesceWithFallback('pm_width', 'parent_width');
			$heightCoalesce = $this->queryBuilder->coalesceWithFallback('pm_height', 'parent_height');
			$productsWithDimensions = (int) $wpdb->get_var(
				"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
				{$dimensionJoins}
				{$digitalFlagsJoin}
				WHERE {$shippableWhere}
				AND ({$lengthCoalesce} IS NOT NULL)
				AND ({$widthCoalesce} IS NOT NULL)
				AND ({$heightCoalesce} IS NOT NULL)"
			);

			$weightRange = $this->queryBuilder->getWeightRange();
			$dimensionRange = $this->queryBuilder->getDimensionRange();

			$output = $this->buildAuditOutput(
				$weightUnit,
				$dimensionUnit,
				$totalProducts,
				$productsWithWeight,
				$productsWithDimensions,
				$weightRange,
				$dimensionRange
			);

			if ($detailed) {
				$output['missing_weight_products'] = $this->queryBuilder->getMissingWeightProducts($limit);
				$output['missing_dimensions_products'] = $this->queryBuilder->getMissingDimensionsProducts($limit);
				$output['suspicious_data_products'] = $this->queryBuilder->getSuspiciousDataProducts($weightUnit, $dimensionUnit, $limit);
			}

			return $output;
		} catch (Throwable $throwable) {
			// Returned, not printed: this service runs over HTTP for the MCP
			// endpoint too, where WP_CLI does not exist.
			return ['error' => sprintf('Product audit failed: %s', $throwable->getMessage())];
		}
	}

	/**
	 * Store weight and dimension units.
	 *
	 * @return array{weight: string, dimension: string}
	 */
	private function getStoreUnits(): array
	{
		return [
			'weight' => (string) get_option('woocommerce_weight_unit', 'kg'),
			'dimension' => (string) get_option('woocommerce_dimension_unit', 'cm'),
		];
	}

	/**
	 * Build the structured audit output array from raw audit counts and ranges.
	 *
	 * Computes derived values (missing counts, completeness percentage) from
	 * the raw query results so runAudit() stays focused on orchestration.
	 *
	 * @param string $weightUnit             Store weight unit (e.g. 'lbs', 'kg')
	 * @param string $dimensionUnit          Store dimension unit (e.g. 'in', 'cm')
	 * @param int $totalProducts          Total number of physical/shippable products
	 * @param int $productsWithWeight     Products that have a non-empty weight value
	 * @param int $productsWithDimensions Products that have all three dimension values
	 * @param array<string, mixed>|null $weightRange            Min/max/avg weight range from query builder
	 * @param array<string, mixed>|null $dimensionRange         Min/max dimension range from query builder
	 * @return array<string, mixed> Structured audit output suitable for caching and display
	 */
	private function buildAuditOutput(
		string $weightUnit,
		string $dimensionUnit,
		int $totalProducts,
		int $productsWithWeight,
		int $productsWithDimensions,
		?array $weightRange,
		?array $dimensionRange
	): array {
		$productsMissingWeight = $totalProducts - $productsWithWeight;
		$productsMissingDimensions = $totalProducts - $productsWithDimensions;
		$productsComplete = $totalProducts - max($productsMissingWeight, $productsMissingDimensions);
		$completenessPct = $totalProducts > 0
			? round(($productsComplete / $totalProducts) * 100, 1)
			: 0.0;

		return [
			'units' => ['weight' => $weightUnit, 'dimension' => $dimensionUnit],
			'total_products' => $totalProducts,
			'products_with_weight' => $productsWithWeight,
			'products_with_dimensions' => $productsWithDimensions,
			'products_missing_weight' => $productsMissingWeight,
			'products_missing_dimensions' => $productsMissingDimensions,
			'products_complete' => $productsComplete,
			'completeness_pct' => $completenessPct,
			'weight_range' => $weightRange,
			'dimension_range' => $dimensionRange,
		];
	}
}
