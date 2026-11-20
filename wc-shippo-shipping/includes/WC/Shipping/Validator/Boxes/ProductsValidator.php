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

namespace OneTeamSoftware\WC\Shipping\Validator\Boxes;

use OneTeamSoftware\WC\Shipping\Plugin;
use OneTeamSoftware\WC\Shipping\ShippableProductQueryBuilder;
use OneTeamSoftware\WC\Shipping\Validator\AbstractValidator;
use OneTeamSoftware\WP\FormSectionValidator\ValidationResult;

// Same invariant as ShippableProductQueryBuilder: every interpolated fragment
// in the count queries is built internally (table names, hardcoded meta keys,
// JOIN clauses from the query builder) and never carries request data.
// Per-line ignores are impossible inside the multi-line SQL strings.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared

/**
 * Products validator
 *
 * Validates that products have proper weight and dimensions
 * configured for accurate shipping rate calculations.
 *
 * Compatible with HPOS — products still use wp_posts/wp_postmeta
 * regardless of order storage mode.
 */
class ProductsValidator extends AbstractValidator
{
	protected const CACHE_EXPIRATION = HOUR_IN_SECONDS;

	/** Cache types — kept in one place so registerCacheInvalidationHooks() and clearCachedCounts() stay in sync. */
	private const CACHE_TYPES = ['total', 'no_weight', 'no_dimensions'];

	public const VALIDATOR_ID = 'products_valid';

	protected string $id = self::VALIDATOR_ID;
	protected string $name = 'Product Dimensions';
	protected int $priority = 45;  // Before boxes (50)
	protected ?string $section = 'boxes';
	protected ?string $resultSection = 'boxes';

	/**
	 * Query builder for shippable product SQL
	 */
	private ShippableProductQueryBuilder $queryBuilder;

	/**
	 * @param Plugin $plugin
	 */
	public function __construct(Plugin $plugin)
	{
		parent::__construct($plugin);

		$this->queryBuilder = new ShippableProductQueryBuilder();
	}

	/**
	 * Validate product dimensions configuration
	 *
	 * Reads cached counts ONLY — the catalog queries run in the background
	 * audit endpoint ({@see computeNextMissingCount()}), never inline in a
	 * save or test-configuration request, so large stores cannot time out.
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return ValidationResult Validation result
	 */
	public function validate(array $settings): ValidationResult
	{
		$this->logger->debug(__FILE__, __LINE__, 'validate: %s', $this->id);

		$totalProducts = $this->getCachedCount('total');
		$productsWithoutWeight = $this->getCachedCount('no_weight');
		$productsWithoutDimensions = $this->getCachedCount('no_dimensions');

		if ($totalProducts === null || $productsWithoutWeight === null || $productsWithoutDimensions === null) {
			return $this->info($this->__('Product dimension audit is running — results will appear shortly'));
		}

		if ($totalProducts === 0) {
			return $this->info($this->__('No products found in store'));
		}

		$validProducts = $totalProducts - max($productsWithoutWeight, $productsWithoutDimensions);
		$validPercentage = $totalProducts > 0 ? ($validProducts / $totalProducts) * 100 : 0;

		$issues = [];
		if ($productsWithoutWeight > 0) {
			$issues[] = $this->sprintf('%d product(s) missing weight', $productsWithoutWeight);
		}
		if ($productsWithoutDimensions > 0) {
			$issues[] = $this->sprintf('%d product(s) missing dimensions', $productsWithoutDimensions);
		}

		// Boxes provide fallback dimensions, so their presence softens our verdict.
		$hasBoxes = $this->hasEnabledBoxes($settings);

		if ($validPercentage < 50) {
			if (!$hasBoxes) {
				return $this->fail(
					$this->sprintf('Only %d%% of products have valid dimensions', (int)$validPercentage),
					$issues,
					$this->__('Add weight and dimensions to your products, or configure shipping boxes with default dimensions.')
				);
			}

			return $this->warning(
				$this->sprintf('Only %d%% of products have valid dimensions', (int)$validPercentage),
				$issues,
				$this->__('Products without dimensions will use box dimensions for rate calculations.')
			);
		}

		if (!empty($issues)) {
			return $this->warning(
				$this->sprintf('%d%% of products have valid dimensions', (int)$validPercentage),
				$issues,
				$this->__('Add weight and dimensions to remaining products for more accurate shipping rates.')
			);
		}

		return $this->pass($this->sprintf('All %d products have valid dimensions', $totalProducts));
	}

	/**
	 * Check if product dimension validation is enabled
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True when the Validate Products option is on (default)
	 */
	public function isEnabled(array $settings): bool
	{
		return filter_var($settings['validateProducts'] ?? 'yes', FILTER_VALIDATE_BOOLEAN);
	}

	/**
	 * Compute the next missing cached count, one query per call
	 *
	 * The audit endpoint calls this repeatedly (one AJAX request per count)
	 * so no single request runs longer than a single catalog query. Each
	 * computed count is cached immediately, so an interrupted run resumes
	 * where it stopped.
	 *
	 * @return string|null The cache type computed by this call, or null when all counts are cached
	 */
	public function computeNextMissingCount(): ?string
	{
		foreach (self::CACHE_TYPES as $cacheType) {
			if ($this->getCachedCount($cacheType) === null) {
				if ($cacheType === 'total') {
					$this->getTotalProductCount();
				} elseif ($cacheType === 'no_weight') {
					$this->getProductsWithoutWeightCount();
				} else {
					$this->getProductsWithoutDimensionsCount();
				}

				return $cacheType;
			}
		}

		return null;
	}

	/**
	 * Register WP hooks that clear the cached counts when products change.
	 *
	 * Idempotent — safe to call multiple times (WP de-duplicates identical
	 * callback registrations). Call once from plugin bootstrap.
	 *
	 * @param string $pluginId The plugin id whose cache to invalidate.
	 * @return void
	 */
	public static function registerCacheInvalidationHooks(string $pluginId): void
	{
		$invalidate = static function () use ($pluginId): void {
			self::clearCachedCounts($pluginId);
		};

		add_action('save_post_product', $invalidate);
		add_action('save_post_product_variation', $invalidate);
		add_action('woocommerce_update_product', $invalidate);
		add_action('woocommerce_update_product_variation', $invalidate);
		add_action('woocommerce_delete_product', $invalidate);
		add_action('woocommerce_delete_product_variation', $invalidate);
		add_action('woocommerce_trash_product', $invalidate);
		add_action('woocommerce_trash_product_variation', $invalidate);
	}

	/**
	 * Delete the three cached count transients for a given plugin id.
	 *
	 * @param string $pluginId The plugin id whose cached counts to clear.
	 * @return void
	 */
	public static function clearCachedCounts(string $pluginId): void
	{
		foreach (self::CACHE_TYPES as $type) {
			delete_transient(self::buildCacheKey($pluginId, $type));
		}
	}

	/**
	 * Check if there are enabled boxes configured
	 *
	 * @param array<string, mixed> $settings Plugin settings
	 * @return bool True if at least one box is enabled
	 */
	protected function hasEnabledBoxes(array $settings): bool
	{
		$boxes = $settings['boxes'] ?? [];
		if (empty($boxes) || !is_array($boxes)) {
			return false;
		}

		foreach ($boxes as $box) {
			if (filter_var($box['enabled'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get cache key for product count queries
	 *
	 * @param string $type Type of count (total, no_weight, no_dimensions)
	 * @return string Cache key
	 */
	protected function getCacheKey(string $type): string
	{
		return self::buildCacheKey($this->plugin->getPluginId(), $type);
	}

	/**
	 * Read a cached count without computing it
	 *
	 * @param string $type Cache-key suffix (e.g. 'total', 'no_weight')
	 * @return int|null Cached count, or null when not cached
	 */
	protected function getCachedCount(string $type): ?int
	{
		$cached = get_transient($this->getCacheKey($type));
		if ($cached === false) {
			return null;
		}

		return (int) $cached;
	}

	/**
	 * Run a COUNT query through the transient cache.
	 *
	 * @param string   $type    Cache-key suffix (e.g. 'total', 'no_weight').
	 * @param callable $compute Returns the int count to cache.
	 * @return int
	 */
	protected function cachedCount(string $type, callable $compute): int
	{
		$cached = $this->getCachedCount($type);
		if ($cached !== null) {
			return $cached;
		}

		$count = (int) $compute();
		set_transient($this->getCacheKey($type), $count, self::CACHE_EXPIRATION);
		return $count;
	}

	/**
	 * SQL fragment matching when a joined postmeta row is empty or missing.
	 *
	 * @param string $alias Postmeta join alias.
	 * @return string
	 */
	protected function metaEmpty(string $alias): string
	{
		return "({$alias}.meta_value IS NULL OR {$alias}.meta_value = '')";
	}

	/**
	 * @return int Number of published shippable simple products and variations
	 */
	protected function getTotalProductCount(): int
	{
		return $this->cachedCount('total', function () {
			global $wpdb;
			return $wpdb->get_var(
				"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
				{$this->queryBuilder->getDigitalFlagsJoin()}
				WHERE {$this->queryBuilder->getShippableProductWhere()}"
			);
		});
	}

	/**
	 * Variations fall back to parent meta to match WC_Product_Variation's
	 * runtime inheritance — a parent-only weight setup must NOT be flagged.
	 *
	 * @return int Number of products effectively missing weight
	 */
	protected function getProductsWithoutWeightCount(): int
	{
		return $this->cachedCount('no_weight', function () {
			global $wpdb;
			return $wpdb->get_var(
				"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_weight'
				{$this->queryBuilder->parentMetaJoin('pm_parent', '_weight')}
				{$this->queryBuilder->getDigitalFlagsJoin()}
				WHERE {$this->queryBuilder->getShippableProductWhere()}
				AND {$this->metaEmpty('pm')}
				AND {$this->metaEmpty('pm_parent')}"
			);
		});
	}

	/**
	 * Variations fall back to parent meta per-axis to match WC_Product_Variation's
	 * runtime inheritance. Missing means: for at least one axis, neither the
	 * product nor its parent has a value.
	 *
	 * @return int Number of products effectively missing length, width, or height
	 */
	protected function getProductsWithoutDimensionsCount(): int
	{
		return $this->cachedCount('no_dimensions', function () {
			global $wpdb;

			$missingAxis = [];
			foreach (['l' => '_length', 'w' => '_width', 'h' => '_height'] as $key => $metaKey) {
				$missingAxis[] = "({$this->metaEmpty("pm_{$key}")} AND {$this->metaEmpty("pm_{$key}p")})";
			}

			return $wpdb->get_var(
				"SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} pm_l ON p.ID = pm_l.post_id AND pm_l.meta_key = '_length'
				LEFT JOIN {$wpdb->postmeta} pm_w ON p.ID = pm_w.post_id AND pm_w.meta_key = '_width'
				LEFT JOIN {$wpdb->postmeta} pm_h ON p.ID = pm_h.post_id AND pm_h.meta_key = '_height'
				{$this->queryBuilder->parentMetaJoin('pm_lp', '_length')}
				{$this->queryBuilder->parentMetaJoin('pm_wp', '_width')}
				{$this->queryBuilder->parentMetaJoin('pm_hp', '_height')}
				{$this->queryBuilder->getDigitalFlagsJoin()}
				WHERE {$this->queryBuilder->getShippableProductWhere()}
				AND (" . implode(' OR ', $missingAxis) . ')'
			);
		});
	}

	/**
	 * Build the transient key for a given plugin id and count type.
	 * Static so cache invalidation hooks can clear without an instance.
	 *
	 * @param string $pluginId The plugin id.
	 * @param string $type     The count type.
	 * @return string
	 */
	private static function buildCacheKey(string $pluginId, string $type): string
	{
		return $pluginId . '_products_' . $type . '_count';
	}
}
