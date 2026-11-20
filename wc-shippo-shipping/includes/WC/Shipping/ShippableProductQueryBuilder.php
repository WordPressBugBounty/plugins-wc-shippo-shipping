<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping;

/**
 * Builds SQL fragments for querying shippable WooCommerce products.
 *
 * Encapsulates the shared SQL patterns used by ProductsCommand and
 * ProductsValidator for querying product weight, dimensions, and
 * shipping eligibility with variation parent fallback.
 */

// Every interpolated fragment in this file is built internally by this same
// class (table names, hardcoded meta keys, JOIN clauses) and never contains
// request data; the one variable-length piece (LIMIT) goes through
// $wpdb->prepare(). Callers of buildMetaJoins()/buildMetaSelectExpressions()
// must keep passing hardcoded meta keys — never wire request input into
// $metaKeys. Per-line ignores are impossible inside the multi-line SQL
// strings, so the sniff is disabled for the whole builder.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
class ShippableProductQueryBuilder
{
	/**
	 * Suspicious weight threshold for metric stores (kg).
	 *
	 * @var float
	 */
	private const SUSPICIOUS_WEIGHT_THRESHOLD_KG = 32.0;

	/**
	 * Suspicious weight threshold for imperial stores (lbs).
	 *
	 * @var float
	 */
	private const SUSPICIOUS_WEIGHT_THRESHOLD_LBS = 70.0;

	/**
	 * Suspicious dimension threshold for metric stores (cm).
	 *
	 * @var float
	 */
	private const SUSPICIOUS_DIMENSION_THRESHOLD_CM = 183.0;

	/**
	 * Suspicious dimension threshold for imperial stores (in).
	 *
	 * @var float
	 */
	private const SUSPICIOUS_DIMENSION_THRESHOLD_IN = 72.0;

	/**
	 * LEFT JOIN fragment for virtual/downloadable flags.
	 *
	 * Must be included in any query that uses getShippableProductWhere().
	 *
	 * @return string SQL JOIN fragment
	 */
	public function getDigitalFlagsJoin(): string
	{
		global $wpdb;

		return "LEFT JOIN {$wpdb->postmeta} _vm ON p.ID = _vm.post_id AND _vm.meta_key = '_virtual'
			LEFT JOIN {$wpdb->postmeta} _dm ON p.ID = _dm.post_id AND _dm.meta_key = '_downloadable'";
	}

	/**
	 * LEFT JOIN onto the variation's parent postmeta for a given key.
	 *
	 * Enables variation-to-parent fallback for weight/dimension values,
	 * matching WC_Product_Variation's runtime inheritance behavior.
	 *
	 * @param string $alias   Join alias (e.g., 'parent_weight')
	 * @param string $metaKey Postmeta key (e.g., '_weight')
	 * @return string SQL JOIN fragment
	 */
	public function parentMetaJoin(string $alias, string $metaKey): string
	{
		global $wpdb;

		return "LEFT JOIN {$wpdb->postmeta} {$alias} ON p.post_parent = {$alias}.post_id
			AND {$alias}.meta_key = '{$metaKey}'
			AND p.post_type = 'product_variation'";
	}

	/**
	 * WHERE clause fragment that filters to shippable products only.
	 *
	 * Excludes variable/external/grouped parent products (via NOT EXISTS),
	 * virtual products, and downloadable-only products.
	 *
	 * IMPORTANT: Requires getDigitalFlagsJoin() to be present in FROM clause.
	 *
	 * @return string SQL WHERE fragment (without leading WHERE/AND)
	 */
	public function getShippableProductWhere(): string
	{
		global $wpdb;

		return "p.post_status = 'publish'
			AND (
				(p.post_type = 'product' AND NOT EXISTS (
					SELECT 1 FROM {$wpdb->term_relationships} _ptr2
					INNER JOIN {$wpdb->term_taxonomy} _ptt2
						ON _ptr2.term_taxonomy_id = _ptt2.term_taxonomy_id
						AND _ptt2.taxonomy = 'product_type'
					INNER JOIN {$wpdb->terms} _t2
						ON _ptt2.term_id = _t2.term_id
						AND _t2.slug IN ('variable', 'external', 'grouped')
					WHERE _ptr2.object_id = p.ID
				))
				OR p.post_type = 'product_variation'
			)
			AND (_vm.meta_value IS NULL OR _vm.meta_value != 'yes')
			AND (_dm.meta_value IS NULL OR _dm.meta_value != 'yes')";
	}

	/**
	 * Build a COALESCE expression for product meta with parent fallback.
	 *
	 * Produces: COALESCE(NULLIF({$directAlias}.meta_value, ''), NULLIF({$parentAlias}.meta_value, ''))
	 *
	 * @param string $directAlias Direct postmeta join alias (e.g., 'pm_weight')
	 * @param string $parentAlias Parent postmeta join alias (e.g., 'parent_weight')
	 * @return string SQL COALESCE expression
	 */
	public function coalesceWithFallback(string $directAlias, string $parentAlias): string
	{
		return "COALESCE(NULLIF({$directAlias}.meta_value, ''), NULLIF({$parentAlias}.meta_value, ''))";
	}

	/**
	 * Build LEFT JOIN clauses for a set of meta keys (direct + parent fallback).
	 *
	 * Generates:
	 *   - Direct postmeta joins: LEFT JOIN ... AS pm_{key}
	 *   - Parent fallback joins via parentMetaJoin(): AS parent_{key}
	 *
	 * @param array<string, string> $metaKeys Map of alias_suffix => meta_key
	 *   e.g., ['weight' => '_weight', 'length' => '_length']
	 * @return string SQL JOIN fragments
	 */
	public function buildMetaJoins(array $metaKeys): string
	{
		global $wpdb;
		$joins = '';

		foreach ($metaKeys as $suffix => $metaKey) {
			$directAlias = "pm_{$suffix}";
			$parentAlias = "parent_{$suffix}";

			$joins .= "LEFT JOIN {$wpdb->postmeta} {$directAlias} ON p.ID = {$directAlias}.post_id AND {$directAlias}.meta_key = '{$metaKey}'\n";
			$joins .= $this->parentMetaJoin($parentAlias, $metaKey) . "\n";
		}

		return rtrim($joins);
	}

	/**
	 * Build SELECT expressions for meta keys with parent fallback.
	 *
	 * Produces one COALESCE expression per key, aliased by the key suffix:
	 *   COALESCE(NULLIF(pm_weight.meta_value, ''), NULLIF(parent_weight.meta_value, '')) AS weight
	 *
	 * @param array<string, string> $metaKeys Map of alias_suffix => meta_key
	 * @return string Comma-separated SELECT expressions
	 */
	public function buildMetaSelectExpressions(array $metaKeys): string
	{
		$expressions = [];
		foreach ($metaKeys as $suffix => $metaKey) {
			$directAlias = "pm_{$suffix}";
			$parentAlias = "parent_{$suffix}";
			$expressions[] = $this->coalesceWithFallback($directAlias, $parentAlias) . " AS {$suffix}";
		}
		return implode(",\n    ", $expressions);
	}

	/**
	 * Get the total count of shippable products.
	 *
	 * @return int
	 */
	public function getTotalProductCount(): int
	{
		global $wpdb;

		return (int) $wpdb->get_var(
			"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
			{$this->getDigitalFlagsJoin()}
			WHERE {$this->getShippableProductWhere()}"
		);
	}

	/**
	 * Get weight range (min, max, avg) for shippable products.
	 *
	 * @return array{min: float, max: float, avg: float}|null
	 */
	public function getWeightRange(): ?array
	{
		global $wpdb;

		$coalesceExpr = $this->coalesceWithFallback('pm_weight', 'parent_weight');
		// Meta values are stored as text, so MIN/MAX must compare numerically (else "10" sorts before "9.9").
		$numericExpr = "CAST({$coalesceExpr} AS DECIMAL(12,4))";

		$row = $wpdb->get_row(
			"SELECT
				MIN({$numericExpr}) AS min_weight,
				MAX({$numericExpr}) AS max_weight,
				AVG({$numericExpr}) AS avg_weight
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm_weight ON p.ID = pm_weight.post_id AND pm_weight.meta_key = '_weight'
			{$this->parentMetaJoin('parent_weight', '_weight')}
			{$this->getDigitalFlagsJoin()}
			WHERE {$this->getShippableProductWhere()}
			AND {$coalesceExpr} IS NOT NULL",
			ARRAY_A
		);

		if ($row === null || $row['min_weight'] === null) {
			return null;
		}

		return [
			'min' => round((float) $row['min_weight'], 2),
			'max' => round((float) $row['max_weight'], 2),
			'avg' => round((float) $row['avg_weight'], 2),
		];
	}

	/**
	 * Get dimension range (min/max per axis) for shippable products.
	 *
	 * @return array<string, float|null>|null
	 */
	public function getDimensionRange(): ?array
	{
		global $wpdb;

		// Meta values are stored as text, so MIN/MAX must compare numerically (else "10" sorts before "9.9").
		$row = $wpdb->get_row(
			"SELECT
				MIN(CAST(COALESCE(NULLIF(pm_length.meta_value, ''), NULLIF(parent_length.meta_value, '')) AS DECIMAL(12,4))) AS min_length,
				MAX(CAST(COALESCE(NULLIF(pm_length.meta_value, ''), NULLIF(parent_length.meta_value, '')) AS DECIMAL(12,4))) AS max_length,
				MIN(CAST(COALESCE(NULLIF(pm_width.meta_value, ''), NULLIF(parent_width.meta_value, '')) AS DECIMAL(12,4))) AS min_width,
				MAX(CAST(COALESCE(NULLIF(pm_width.meta_value, ''), NULLIF(parent_width.meta_value, '')) AS DECIMAL(12,4))) AS max_width,
				MIN(CAST(COALESCE(NULLIF(pm_height.meta_value, ''), NULLIF(parent_height.meta_value, '')) AS DECIMAL(12,4))) AS min_height,
				MAX(CAST(COALESCE(NULLIF(pm_height.meta_value, ''), NULLIF(parent_height.meta_value, '')) AS DECIMAL(12,4))) AS max_height
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm_length ON p.ID = pm_length.post_id AND pm_length.meta_key = '_length'
			LEFT JOIN {$wpdb->postmeta} pm_width ON p.ID = pm_width.post_id AND pm_width.meta_key = '_width'
			LEFT JOIN {$wpdb->postmeta} pm_height ON p.ID = pm_height.post_id AND pm_height.meta_key = '_height'
			{$this->parentMetaJoin('parent_length', '_length')}
			{$this->parentMetaJoin('parent_width', '_width')}
			{$this->parentMetaJoin('parent_height', '_height')}
			{$this->getDigitalFlagsJoin()}
			WHERE {$this->getShippableProductWhere()}
			AND COALESCE(NULLIF(pm_length.meta_value, ''), NULLIF(parent_length.meta_value, '')) IS NOT NULL
			AND COALESCE(NULLIF(pm_width.meta_value, ''), NULLIF(parent_width.meta_value, '')) IS NOT NULL
			AND COALESCE(NULLIF(pm_height.meta_value, ''), NULLIF(parent_height.meta_value, '')) IS NOT NULL",
			ARRAY_A
		);

		if ($row === null || $row['min_length'] === null) {
			return null;
		}

		return [
			'min_length' => round((float) $row['min_length'], 2),
			'max_length' => round((float) $row['max_length'], 2),
			'min_width' => round((float) $row['min_width'], 2),
			'max_width' => round((float) $row['max_width'], 2),
			'min_height' => round((float) $row['min_height'], 2),
			'max_height' => round((float) $row['max_height'], 2),
		];
	}

	/**
	 * Get products missing weight data.
	 *
	 * @param int $limit Maximum number of products to return (0 = no limit)
	 * @return array<int, array{id: int, name: string, sku: string, post_type: string}>
	 */
	public function getMissingWeightProducts(int $limit = 500): array
	{
		global $wpdb;

		$limitClause = $this->buildLimitClause($limit);

		$rows = $wpdb->get_results(
			"SELECT p.ID, p.post_title, p.post_type,
				MAX(pm_sku.meta_value) AS sku
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm_weight ON p.ID = pm_weight.post_id AND pm_weight.meta_key = '_weight'
			{$this->parentMetaJoin('parent_weight', '_weight')}
			LEFT JOIN {$wpdb->postmeta} pm_sku ON p.ID = pm_sku.post_id AND pm_sku.meta_key = '_sku'
			{$this->getDigitalFlagsJoin()}
			WHERE {$this->getShippableProductWhere()}
			AND COALESCE(NULLIF(pm_weight.meta_value, ''), NULLIF(parent_weight.meta_value, '')) IS NULL
			GROUP BY p.ID
			{$limitClause}",
			ARRAY_A
		);

		$products = [];
		if (is_array($rows)) {
			foreach ($rows as $row) {
				$products[] = [
					'id' => (int) $row['ID'],
					'name' => $row['post_title'],
					'sku' => $row['sku'] ?? '',
					'post_type' => $row['post_type'],
				];
			}
		}

		return $products;
	}

	/**
	 * Get products missing dimensions, with per-axis detail.
	 *
	 * @param int $limit Maximum number of products to return (0 = no limit)
	 * @return array<int, array{id: int, name: string, sku: string, post_type: string, missing: string[]}>
	 */
	public function getMissingDimensionsProducts(int $limit = 500): array
	{
		global $wpdb;

		$limitClause = $this->buildLimitClause($limit);

		$rows = $wpdb->get_results(
			"SELECT p.ID, p.post_title, p.post_type,
				MAX(pm_sku.meta_value) AS sku,
				MAX(COALESCE(NULLIF(pm_length.meta_value, ''), NULLIF(parent_length.meta_value, ''))) AS length_val,
				MAX(COALESCE(NULLIF(pm_width.meta_value, ''), NULLIF(parent_width.meta_value, ''))) AS width_val,
				MAX(COALESCE(NULLIF(pm_height.meta_value, ''), NULLIF(parent_height.meta_value, ''))) AS height_val
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm_length ON p.ID = pm_length.post_id AND pm_length.meta_key = '_length'
			LEFT JOIN {$wpdb->postmeta} pm_width ON p.ID = pm_width.post_id AND pm_width.meta_key = '_width'
			LEFT JOIN {$wpdb->postmeta} pm_height ON p.ID = pm_height.post_id AND pm_height.meta_key = '_height'
			{$this->parentMetaJoin('parent_length', '_length')}
			{$this->parentMetaJoin('parent_width', '_width')}
			{$this->parentMetaJoin('parent_height', '_height')}
			LEFT JOIN {$wpdb->postmeta} pm_sku ON p.ID = pm_sku.post_id AND pm_sku.meta_key = '_sku'
			{$this->getDigitalFlagsJoin()}
			WHERE {$this->getShippableProductWhere()}
			AND (
				COALESCE(NULLIF(pm_length.meta_value, ''), NULLIF(parent_length.meta_value, '')) IS NULL
				OR COALESCE(NULLIF(pm_width.meta_value, ''), NULLIF(parent_width.meta_value, '')) IS NULL
				OR COALESCE(NULLIF(pm_height.meta_value, ''), NULLIF(parent_height.meta_value, '')) IS NULL
			)
			GROUP BY p.ID
			{$limitClause}",
			ARRAY_A
		);

		$products = [];
		if (is_array($rows)) {
			foreach ($rows as $row) {
				$missing = [];
				if ($row['length_val'] === null) {
					$missing[] = 'length';
				}
				if ($row['width_val'] === null) {
					$missing[] = 'width';
				}
				if ($row['height_val'] === null) {
					$missing[] = 'height';
				}

				$products[] = [
					'id' => (int) $row['ID'],
					'name' => $row['post_title'],
					'sku' => $row['sku'] ?? '',
					'post_type' => $row['post_type'],
					'missing' => $missing,
				];
			}
		}

		return $products;
	}

	/**
	 * Get products with suspicious weight or dimension data.
	 *
	 * @param string $weightUnit    Store weight unit ('lbs' or 'kg')
	 * @param string $dimensionUnit Store dimension unit ('in' or 'cm')
	 * @param int $limit         Maximum number of products to return (0 = no limit)
	 * @return array<int, array<string, mixed>>
	 */
	public function getSuspiciousDataProducts(string $weightUnit, string $dimensionUnit, int $limit = 500): array
	{
		global $wpdb;

		$weightThreshold = ($weightUnit === 'kg')
			? self::SUSPICIOUS_WEIGHT_THRESHOLD_KG
			: self::SUSPICIOUS_WEIGHT_THRESHOLD_LBS;
		$dimensionThreshold = ($dimensionUnit === 'cm')
			? self::SUSPICIOUS_DIMENSION_THRESHOLD_CM
			: self::SUSPICIOUS_DIMENSION_THRESHOLD_IN;
		$limitClause = $this->buildLimitClause($limit);

		// Compare meta values numerically (text columns) and filter to only
		// suspicious rows in SQL so LIMIT bounds suspicious results, not rows
		// scanned. CAST to DECIMAL matches the numeric handling used by the
		// range queries. The threshold expression lives in WHERE (not HAVING)
		// so it is portable under ONLY_FULL_GROUP_BY (no aggregation/grouping).
		$weightExpr = $this->coalesceWithFallback('pm_weight', 'parent_weight');
		$lengthExpr = $this->coalesceWithFallback('pm_length', 'parent_length');
		$widthExpr = $this->coalesceWithFallback('pm_width', 'parent_width');
		$heightExpr = $this->coalesceWithFallback('pm_height', 'parent_height');

		$suspiciousWhere = $wpdb->prepare(
			"(CAST({$weightExpr} AS DECIMAL(12,4)) > %f
				OR CAST({$lengthExpr} AS DECIMAL(12,4)) > %f
				OR CAST({$widthExpr} AS DECIMAL(12,4)) > %f
				OR CAST({$heightExpr} AS DECIMAL(12,4)) > %f)",
			$weightThreshold,
			$dimensionThreshold,
			$dimensionThreshold,
			$dimensionThreshold
		);

		$rows = $wpdb->get_results(
			"SELECT p.ID, p.post_title, p.post_type,
				MAX(pm_sku.meta_value) AS sku,
				MAX({$weightExpr}) AS weight,
				MAX({$lengthExpr}) AS length,
				MAX({$widthExpr}) AS width,
				MAX({$heightExpr}) AS height
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm_weight ON p.ID = pm_weight.post_id AND pm_weight.meta_key = '_weight'
			LEFT JOIN {$wpdb->postmeta} pm_length ON p.ID = pm_length.post_id AND pm_length.meta_key = '_length'
			LEFT JOIN {$wpdb->postmeta} pm_width ON p.ID = pm_width.post_id AND pm_width.meta_key = '_width'
			LEFT JOIN {$wpdb->postmeta} pm_height ON p.ID = pm_height.post_id AND pm_height.meta_key = '_height'
			{$this->parentMetaJoin('parent_weight', '_weight')}
			{$this->parentMetaJoin('parent_length', '_length')}
			{$this->parentMetaJoin('parent_width', '_width')}
			{$this->parentMetaJoin('parent_height', '_height')}
			LEFT JOIN {$wpdb->postmeta} pm_sku ON p.ID = pm_sku.post_id AND pm_sku.meta_key = '_sku'
			{$this->getDigitalFlagsJoin()}
			WHERE {$this->getShippableProductWhere()}
			AND {$suspiciousWhere}
			GROUP BY p.ID
			{$limitClause}",
			ARRAY_A
		);

		$products = [];
		if (is_array($rows)) {
			foreach ($rows as $row) {
				$issues = [];
				$weight = $row['weight'] !== null ? (float) $row['weight'] : null;
				$length = $row['length'] !== null ? (float) $row['length'] : null;
				$width = $row['width'] !== null ? (float) $row['width'] : null;
				$height = $row['height'] !== null ? (float) $row['height'] : null;

				if ($weight !== null && $weight > $weightThreshold) {
					$issues[] = 'weight_exceeds_' . $weightThreshold . $weightUnit;
				}
				if ($length !== null && $length > $dimensionThreshold) {
					$issues[] = 'dimension_exceeds_' . $dimensionThreshold . $dimensionUnit;
				}
				if ($width !== null && $width > $dimensionThreshold) {
					$issues[] = 'dimension_exceeds_' . $dimensionThreshold . $dimensionUnit;
				}
				if ($height !== null && $height > $dimensionThreshold) {
					$issues[] = 'dimension_exceeds_' . $dimensionThreshold . $dimensionUnit;
				}

				if (!empty($issues)) {
					$products[] = [
						'id' => (int) $row['ID'],
						'name' => $row['post_title'],
						'sku' => $row['sku'] ?? '',
						'weight' => $weight !== null ? round($weight, 2) : null,
						'length' => $length !== null ? round($length, 2) : null,
						'width' => $width !== null ? round($width, 2) : null,
						'height' => $height !== null ? round($height, 2) : null,
						'issues' => $issues,
					];
				}
			}
		}

		return $products;
	}

	/**
	 * Build a safe LIMIT clause for the given row cap.
	 *
	 * Routes the limit through $wpdb->prepare with a %d placeholder so a future
	 * signature change cannot introduce SQL injection at the interpolation site.
	 * A non-positive limit means "no limit" and yields an empty clause.
	 *
	 * @param int $limit Maximum number of rows (0 or negative = no limit)
	 * @return string SQL LIMIT clause, or empty string when unbounded
	 */
	private function buildLimitClause(int $limit): string
	{
		if ($limit <= 0) {
			return '';
		}

		global $wpdb;

		return $wpdb->prepare('LIMIT %d', $limit);
	}
}
