<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\CLI;

use OneTeamSoftware\WC\Shipping\Plugin;
use OneTeamSoftware\WC\Shipping\Service\ProductAuditService;
use OneTeamSoftware\WC\Shipping\ShippableProductQueryBuilder;
use Throwable;
use WP_CLI;

use function WP_CLI\Utils\format_items;

// Same invariant as ShippableProductQueryBuilder/ProductAuditService: the
// interpolated fragments are built internally (builder methods, hardcoded
// meta keys) and $productIdList is intval-mapped before interpolation.
// Per-line ignores are impossible inside the multi-line SQL strings.
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared
/**
 * Product shipping analytics for box planning and shipping readiness.
 *
 * ## OPTIONS
 *
 * [<subcommand>]
 * : Subcommand to run.
 * ---
 * default: audit
 * options:
 *   - audit
 *   - stats
 *   - fit-box
 *   - orders
 * ---
 *
 * [--format=<format>]
 * : Output format: table or json.
 * ---
 * default: table
 * options:
 *   - table
 *   - json
 * ---
 *
 * [--detailed]
 * : Include individual product lists (audit only).
 *
 * [--limit=<count>]
 * : For audit: maximum products in detailed lists. For orders: maximum orders
 *   scanned (default 1000). Use 0 for unlimited (warns on large stores).
 * ---
 * default: 500
 * ---
 *
 * [--since=<date>]
 * : Only analyze orders created on or after this date (YYYY-MM-DD). Orders only.
 *
 * [--length=<length>]
 * : Box length for fit-box subcommand (in store dimension units).
 *
 * [--width=<width>]
 * : Box width for fit-box subcommand (in store dimension units).
 *
 * [--height=<height>]
 * : Box height for fit-box subcommand (in store dimension units).
 *
 * ## EXAMPLES
 *
 *     # Run product shipping readiness audit
 *     wp <namespace> products audit
 *
 *     # Audit with detailed product lists
 *     wp <namespace> products audit --detailed
 *
 *     # Product dimension statistics
 *     wp <namespace> products stats
 *
 *     # Check how many products fit in a specific box
 *     wp <namespace> products fit-box --length=11 --width=8.5 --height=5.5
 *
 *     # Order shipping analysis (bounded to the most recent 1000 orders)
 *     wp <namespace> products orders
 *
 *     # Order analysis bounded to 5000 most recent orders since a date
 *     wp <namespace> products orders --limit=5000 --since=2025-01-01
 */
class ProductsCommand extends AbstractCommand
{
	/**
	 * Transient keys for caching
	 *
	 * @var array<int, string>
	 */
	private const CACHE_KEYS = ['products_audit', 'products_stats', 'products_orders'];

	/**
	 * Cache expiration in seconds
	 *
	 * @var int
	 */
	private const CACHE_EXPIRATION = 3600;

	/**
	 * Default maximum products included in detailed audit lists.
	 *
	 * @var int
	 */
	private const DEFAULT_DETAILED_LIMIT = 500;

	/**
	 * Default maximum orders scanned by the orders subcommand.
	 *
	 * @var int
	 */
	private const DEFAULT_ORDERS_LIMIT = 1000;

	/**
	 * Number of orders fetched per page when streaming orders.
	 *
	 * @var int
	 */
	private const ORDERS_PAGE_SIZE = 200;

	/**
	 * Number of top products by volume reported by the stats subcommand.
	 *
	 * @var int
	 */
	private const TOP_PRODUCTS_BY_VOLUME = 20;

	/**
	 * Number of top destinations reported by the orders subcommand.
	 *
	 * @var int
	 */
	private const TOP_DESTINATIONS = 10;

	/**
	 * Number of largest multi-item orders reported by the orders subcommand.
	 *
	 * @var int
	 */
	private const TOP_MULTI_ITEM_ORDERS = 10;

	/**
	 * Number of unfit products sampled by the fit-box subcommand.
	 *
	 * @var int
	 */
	private const UNFIT_PRODUCTS_SAMPLE_SIZE = 5;

	/**
	 * Imperial volume thresholds (cubic inches) for size-distribution buckets.
	 *
	 * @var array<int, float>
	 */
	private const SIZE_THRESHOLDS_IMPERIAL = [
		'tiny' => 100.0,
		'small' => 500.0,
		'medium' => 2000.0,
		'large' => 8000.0,
	];

	/**
	 * Metric volume thresholds (cubic centimetres) for size-distribution buckets.
	 *
	 * @var array<int, float>
	 */
	private const SIZE_THRESHOLDS_METRIC = [
		'tiny' => 1639.0,
		'small' => 8195.0,
		'medium' => 32778.0,
		'large' => 131115.0,
	];

	/**
	 * Query builder for shippable product SQL
	 */
	private ShippableProductQueryBuilder $queryBuilder;

	/**
	 * Runs the audit; this command only formats the result.
	 */
	private ProductAuditService $productAuditService;

	/**
	 * Constructor
	 *
	 * @param Plugin $plugin
	 */
	public function __construct(Plugin $plugin)
	{
		parent::__construct($plugin);

		$this->queryBuilder = new ShippableProductQueryBuilder();
		$this->productAuditService = new ProductAuditService($plugin);
		$this->registerCacheInvalidation();
	}

	/**
	 * Route to the appropriate subcommand.
	 *
	 * @param array<int, string> $args      positional arguments
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	public function __invoke(array $args, array $assocArgs): void
	{
		$subcommand = $args[0] ?? 'audit';
		// ProductsCommand emits rich NESTED audit/stats/orders/fit-box objects that
		// are not flat record rows, so it keeps its structured json_encode output
		// and table sub-tables. Restrict to table+json so csv/yaml/count are
		// rejected with a clear error rather than silently mis-handled.
		$format = $this->resolveFormat($assocArgs, ['table', 'json']);

		switch ($subcommand) {
			case 'stats':
				$this->runStats($format);
				break;
			case 'fit-box':
				$this->runFitBox($format, $assocArgs);
				break;
			case 'orders':
				$this->runOrders($format, $assocArgs);
				break;
			case 'audit':
			default:
				$detailed = isset($assocArgs['detailed']);
				$limit = isset($assocArgs['limit']) ? (int) $assocArgs['limit'] : self::DEFAULT_DETAILED_LIMIT;
				$this->runAudit($format, $detailed, $limit);
				break;
		}
	}

	/**
	 * Product shipping readiness audit.
	 *
	 * @param string $format   Output format
	 * @param bool $detailed Whether to include product lists
	 * @param int $limit    Maximum detailed rows to list per section (0 = unlimited)
	 * @return void
	 */
	private function runAudit(string $format, bool $detailed, int $limit = self::DEFAULT_DETAILED_LIMIT): void
	{
		// Detailed runs produce a limit-bounded blob with extra product lists, so
		// they must never share the summary cache entry (otherwise a later
		// non-detailed audit would return stale detailed data, or a detailed run
		// with a different --limit would reuse the wrong list). Detailed runs both
		// bypass the cache read and skip the cache write below.
		$cacheKey = $this->pluginId . '_products_audit';
		$cached = get_transient($cacheKey);
		if ($cached !== false && !$detailed) {
			$this->outputAudit($cached, $format, false);
			return;
		}

		$output = $this->productAuditService->executeAudit($detailed, $limit);

		// The service returns its failures as data; the CLI is the boundary
		// that turns one into a non-zero exit.
		if (isset($output['error'])) {
			WP_CLI::error((string) $output['error']);
			return;
		}

		// Only the summary (non-detailed) shape is cacheable under this key.
		if (!$detailed) {
			set_transient($cacheKey, $output, self::CACHE_EXPIRATION);
		}

		$this->outputAudit($output, $format, $detailed);
	}

	/**
	 * Output audit results in the requested format.
	 *
	 * @param array<string, mixed> $output   Audit data
	 * @param string $format   Output format
	 * @param bool $detailed Whether detailed output was requested
	 * @return void
	 */
	private function outputAudit(array $output, string $format, bool $detailed): void
	{
		if ($format === 'json') {
			WP_CLI::log($this->encodeJson($output));
			return;
		}

		$rows = [
			['Metric' => 'Total physical products', 'Count' => (string) $output['total_products'], 'Details' => ''],
			['Metric' => 'Products with weight', 'Count' => (string) $output['products_with_weight'], 'Details' => ''],
			['Metric' => 'Products with dimensions', 'Count' => (string) $output['products_with_dimensions'], 'Details' => ''],
			['Metric' => 'Products missing weight', 'Count' => (string) $output['products_missing_weight'], 'Details' => ''],
			['Metric' => 'Products missing dimensions', 'Count' => (string) $output['products_missing_dimensions'], 'Details' => ''],
			['Metric' => 'Complete products', 'Count' => (string) $output['products_complete'], 'Details' => $output['completeness_pct'] . '%'],
		];

		WP_CLI::log('');
		format_items('table', $rows, ['Metric', 'Count', 'Details']);
	}

	/**
	 * Aggregate product dimension/weight statistics for box planning.
	 *
	 * @param string $format Output format
	 * @return void
	 */
	private function runStats(string $format): void
	{
		$cacheKey = $this->pluginId . '_products_stats';
		$cached = get_transient($cacheKey);
		if ($cached !== false) {
			$this->outputStats($cached, $format);
			return;
		}

		try {
			global $wpdb;

			$units = $this->getStoreUnits();
			$weightUnit = $units['weight'];
			$dimensionUnit = $units['dimension'];

			$digitalFlagsJoin = $this->queryBuilder->getDigitalFlagsJoin();
			$shippableWhere = $this->queryBuilder->getShippableProductWhere();
			$metaKeys = ['weight' => '_weight', 'length' => '_length', 'width' => '_width', 'height' => '_height'];
			$metaSelect = $this->queryBuilder->buildMetaSelectExpressions($metaKeys);
			$metaJoins = $this->queryBuilder->buildMetaJoins($metaKeys);

			// Get all products with complete data
			$products = $wpdb->get_results(
				"SELECT p.ID, p.post_title,
					{$metaSelect}
				FROM {$wpdb->posts} p
				{$metaJoins}
				{$digitalFlagsJoin}
				WHERE {$shippableWhere}
				HAVING weight IS NOT NULL AND length IS NOT NULL AND width IS NOT NULL AND height IS NOT NULL",
				ARRAY_A
			);

			$totalPhysical = $this->queryBuilder->getTotalProductCount();
			$withCompleteData = is_array($products) ? count($products) : 0;

			$weightStats = ['min' => 0.0, 'max' => 0.0, 'avg' => 0.0];
			$dimensionStats = [
				'min_length' => 0.0, 'max_length' => 0.0, 'avg_length' => 0.0,
				'min_width' => 0.0, 'max_width' => 0.0, 'avg_width' => 0.0,
				'min_height' => 0.0, 'max_height' => 0.0, 'avg_height' => 0.0,
			];
			$sizeDistribution = [];
			$topProductsByVolume = [];

			if ($withCompleteData > 0 && is_array($products)) {
				$statsData = $this->getSizeDistributionData($products, $dimensionUnit);
				$weightStats = $statsData['weightStats'];
				$dimensionStats = $statsData['dimensionStats'];
				$sizeDistribution = $statsData['sizeDistribution'];
				$topProductsByVolume = $statsData['topProductsByVolume'];
			}

			$output = [
				'units' => ['weight' => $weightUnit, 'dimension' => $dimensionUnit],
				'summary' => [
					'total_physical' => $totalPhysical,
					'with_complete_data' => $withCompleteData,
					'weight' => $weightStats,
					'dimensions' => $dimensionStats,
				],
				'size_distribution' => $sizeDistribution,
				'top_products_by_volume' => $topProductsByVolume,
			];

			set_transient($cacheKey, $output, self::CACHE_EXPIRATION);
		} catch (Throwable $throwable) {
			WP_CLI::error(sprintf('Product stats failed: %s', $throwable->getMessage()));
			return;
		}

		$this->outputStats($output, $format);
	}

	/**
	 * Extract weight/dimension statistics, size distribution, and top products by volume.
	 *
	 * Processes a product result set into aggregated stats, distribution buckets,
	 * and a top-20-by-volume list. Returns all derived data so runStats() stays flat.
	 *
	 * @param array<int, array<string, mixed>> $products      Product rows with weight/length/width/height keys
	 * @param string $dimensionUnit Store dimension unit (e.g. 'in', 'cm')
	 * @return array{
	 *     weightStats: array<string, float>,
	 *     dimensionStats: array<string, float>,
	 *     sizeDistribution: array<int, array<string, mixed>>,
	 *     topProductsByVolume: array<int, array<string, mixed>>,
	 * }
	 */
	private function getSizeDistributionData(array $products, string $dimensionUnit): array
	{
		$weights = [];
		$lengths = [];
		$widths = [];
		$heights = [];
		$volumes = [];

		foreach ($products as $product) {
			$weight = (float) $product['weight'];
			$length = (float) $product['length'];
			$width = (float) $product['width'];
			$height = (float) $product['height'];

			$weights[] = $weight;
			$lengths[] = $length;
			$widths[] = $width;
			$heights[] = $height;
			$volumes[] = [
				'id' => (int) $product['ID'],
				'name' => $product['post_title'],
				'length' => $length,
				'width' => $width,
				'height' => $height,
				'weight' => $weight,
				'volume' => round($length * $width * $height, 2),
			];
		}

		$weightStats = [
			'min' => round(min($weights), 2),
			'max' => round(max($weights), 2),
			'avg' => round(array_sum($weights) / count($weights), 2),
		];

		$dimensionStats = [
			'min_length' => round(min($lengths), 2),
			'max_length' => round(max($lengths), 2),
			'avg_length' => round(array_sum($lengths) / count($lengths), 2),
			'min_width' => round(min($widths), 2),
			'max_width' => round(max($widths), 2),
			'avg_width' => round(array_sum($widths) / count($widths), 2),
			'min_height' => round(min($heights), 2),
			'max_height' => round(max($heights), 2),
			'avg_height' => round(array_sum($heights) / count($heights), 2),
		];

		$sizeDistribution = $this->calculateSizeDistribution($volumes, $dimensionUnit);

		// Top 20 by volume, descending
		usort($volumes, function (array $productA, array $productB): int {
			return $productB['volume'] <=> $productA['volume'];
		});
		$topProductsByVolume = array_slice($volumes, 0, self::TOP_PRODUCTS_BY_VOLUME);

		return [
			'weightStats' => $weightStats,
			'dimensionStats' => $dimensionStats,
			'sizeDistribution' => $sizeDistribution,
			'topProductsByVolume' => $topProductsByVolume,
		];
	}

	/**
	 * Output stats results in the requested format.
	 *
	 * @param array<string, mixed> $output Stats data
	 * @param string $format Output format
	 * @return void
	 */
	private function outputStats(array $output, string $format): void
	{
		if ($format === 'json') {
			WP_CLI::log($this->encodeJson($output));
			return;
		}

		$rows = [];
		foreach ($output['size_distribution'] as $category) {
			$rows[] = [
				'Category' => $category['category'],
				'Threshold' => $category['threshold'],
				'Count' => (string) $category['count'],
				'Pct' => $category['pct'] . '%',
			];
		}

		WP_CLI::log('');
		format_items('table', $rows, ['Category', 'Threshold', 'Count', 'Pct']);
	}

	/**
	 * Count how many products fit inside a box with given dimensions.
	 *
	 * @param string $format    Output format
	 * @param array<string, mixed> $assocArgs Associative arguments
	 * @return void
	 */
	private function runFitBox(string $format, array $assocArgs): void
	{
		$boxLength = isset($assocArgs['length']) ? (float) $assocArgs['length'] : null;
		$boxWidth = isset($assocArgs['width']) ? (float) $assocArgs['width'] : null;
		$boxHeight = isset($assocArgs['height']) ? (float) $assocArgs['height'] : null;

		if ($boxLength === null || $boxWidth === null || $boxHeight === null) {
			WP_CLI::error('The fit-box subcommand requires --length, --width, and --height parameters.');
			return;
		}

		try {
			global $wpdb;

			$digitalFlagsJoin = $this->queryBuilder->getDigitalFlagsJoin();
			$shippableWhere = $this->queryBuilder->getShippableProductWhere();
			$metaKeys = ['length' => '_length', 'width' => '_width', 'height' => '_height'];
			$metaSelect = $this->queryBuilder->buildMetaSelectExpressions($metaKeys);
			$metaJoins = $this->queryBuilder->buildMetaJoins($metaKeys);

			$products = $wpdb->get_results(
				"SELECT p.ID, p.post_title,
					{$metaSelect}
				FROM {$wpdb->posts} p
				{$metaJoins}
				{$digitalFlagsJoin}
				WHERE {$shippableWhere}
				HAVING length IS NOT NULL AND width IS NOT NULL AND height IS NOT NULL",
				ARRAY_A
			);

			$fitResult = $this->countProductsFitByBox(
				is_array($products) ? $products : [],
				$boxLength,
				$boxWidth,
				$boxHeight
			);

			$output = $this->buildFitBoxOutput(
				$fitResult['totalProducts'],
				$fitResult['fitCount'],
				$fitResult['unfitProducts'],
				['length' => $boxLength, 'width' => $boxWidth, 'height' => $boxHeight]
			);
		} catch (Throwable $throwable) {
			WP_CLI::error(sprintf('Fit-box analysis failed: %s', $throwable->getMessage()));
			return;
		}

		if ($format === 'json') {
			WP_CLI::log($this->encodeJson($output));
			return;
		}

		WP_CLI::log('');
		format_items('table', [
			['Metric' => 'Box dimensions', 'Value' => sprintf('%.2f x %.2f x %.2f', $boxLength, $boxWidth, $boxHeight)],
			['Metric' => 'Products with dimensions', 'Value' => (string) $fitResult['totalProducts']],
			['Metric' => 'Products that fit', 'Value' => (string) $fitResult['fitCount']],
			['Metric' => 'Coverage', 'Value' => $output['coverage_pct'] . '%'],
			['Metric' => 'Products that do NOT fit', 'Value' => (string) count($fitResult['unfitProducts'])],
		], ['Metric', 'Value']);
	}

	/**
	 * Count how many products fit inside a box using dimension rotation.
	 *
	 * Sorts both box and product dimensions ascending, then checks if each
	 * product's sorted dimensions fit within the box's sorted dimensions.
	 * Returns the fit count and the full list of unfit products.
	 *
	 * @param array<int, array<string, mixed>> $products  Product rows with length/width/height keys
	 * @param float $boxLength Box length in store dimension units
	 * @param float $boxWidth  Box width in store dimension units
	 * @param float $boxHeight Box height in store dimension units
	 * @return array{totalProducts: int, fitCount: int, unfitProducts: array<int, array<string, mixed>>}
	 */
	private function countProductsFitByBox(array $products, float $boxLength, float $boxWidth, float $boxHeight): array
	{
		$boxDims = [$boxLength, $boxWidth, $boxHeight];
		sort($boxDims);
		$boxMin = $boxDims[0];
		$boxMid = $boxDims[1];
		$boxMax = $boxDims[2];

		$fitCount = 0;
		$unfitProducts = [];

		foreach ($products as $product) {
			$productDims = [(float) $product['length'], (float) $product['width'], (float) $product['height']];
			sort($productDims);
			$productMin = $productDims[0];
			$productMid = $productDims[1];
			$productMax = $productDims[2];

			if ($productMax <= $boxMax && $productMid <= $boxMid && $productMin <= $boxMin) {
				$fitCount++;
			} else {
				$unfitProducts[] = [
					'id' => (int) $product['ID'],
					'name' => $product['post_title'],
					'length' => round((float) $product['length'], 2),
					'width' => round((float) $product['width'], 2),
					'height' => round((float) $product['height'], 2),
					'volume' => round((float) $product['length'] * (float) $product['width'] * (float) $product['height'], 2),
				];
			}
		}

		// Sort unfit by volume descending for sampling
		usort($unfitProducts, function (array $productA, array $productB): int {
			return $productB['volume'] <=> $productA['volume'];
		});

		return [
			'totalProducts' => count($products),
			'fitCount' => $fitCount,
			'unfitProducts' => $unfitProducts,
		];
	}

	/**
	 * Build the fit-box output structure from computed results.
	 *
	 * @param int $totalProducts Total products with dimension data
	 * @param int $fitCount      Number of products that fit inside the box
	 * @param array<int, array<string, mixed>> $unfitProducts Full list of products that do not fit
	 * @param array{length: float, width: float, height: float} $boxDims       Box dimensions
	 * @return array<string, mixed> Structured output for caching and display
	 */
	private function buildFitBoxOutput(int $totalProducts, int $fitCount, array $unfitProducts, array $boxDims): array
	{
		$unfitSample = array_slice($unfitProducts, 0, self::UNFIT_PRODUCTS_SAMPLE_SIZE);
		$coveragePct = $totalProducts > 0 ? round(($fitCount / $totalProducts) * 100, 1) : 0.0;

		return [
			'box_dimensions' => [
				'length' => round($boxDims['length'], 2),
				'width' => round($boxDims['width'], 2),
				'height' => round($boxDims['height'], 2),
			],
			'total_products_with_dims' => $totalProducts,
			'products_fit' => $fitCount,
			'coverage_pct' => $coveragePct,
			'unfit_products_sample' => $unfitSample,
		];
	}

	/**
	 * Order shipping analysis.
	 *
	 * Uses wc_get_orders() for HPOS compatibility -- works with both
	 * traditional wp_posts storage and custom order tables. Orders are fetched
	 * in pages and stream-aggregated so the full order set is never held in
	 * memory at once. The result set is bounded by --limit (default 1000) to
	 * avoid OOM/timeouts on large stores; pass --limit=0 for unlimited.
	 *
	 * @param string $format    Output format
	 * @param array<string, mixed> $assocArgs Associative arguments
	 * @return void
	 */
	private function runOrders(string $format, array $assocArgs): void
	{
		$limit = isset($assocArgs['limit']) ? (int) $assocArgs['limit'] : self::DEFAULT_ORDERS_LIMIT;
		if ($limit < 0) {
			$limit = self::DEFAULT_ORDERS_LIMIT;
		}
		$since = isset($assocArgs['since']) ? trim((string) $assocArgs['since']) : '';

		// Only the default invocation (default limit, no --since) participates in
		// caching, using the base 'products_orders' key that clearCachedData()
		// invalidates. Bounded variants (--limit override or --since) compute
		// fresh and never read or write a transient, so we never mint suffixed
		// keys that standard cache invalidation would leave behind.
		$isDefaultInvocation = ($limit === self::DEFAULT_ORDERS_LIMIT && $since === '');
		$cacheKey = $this->pluginId . '_products_orders';

		if ($isDefaultInvocation) {
			$cached = get_transient($cacheKey);
			if ($cached !== false) {
				$this->outputOrders($cached, $format);
				return;
			}
		}

		// Iterating large order sets can exceed the default execution time.
		if (function_exists('set_time_limit')) {
			set_time_limit(0);
		}

		try {
			$baseCountry = (string) get_option('woocommerce_default_country', '');
			$baseCountryCode = substr($baseCountry, 0, 2);

			$aggregate = $this->aggregateOrders($limit, $since, $baseCountryCode);
			$totalOrders = $aggregate['orderCount'];

			if ($totalOrders === 0) {
				$output = ['order_count' => 0, 'message' => 'No completed or processing orders found'];
				$this->outputOrders($output, $format);
				return;
			}

			if ($limit > 0 && $totalOrders >= $limit) {
				WP_CLI::warning(sprintf(
					'Order analysis capped at %d orders (--limit). Results may be truncated; raise --limit or use --limit=0 for the full set.',
					$limit
				));
			}

			$itemCountDistribution = $this->getOrderItemCountDistribution($aggregate['itemCountBuckets'], $totalOrders);
			$topDestList = $this->getTopDestinationsFromCounts($aggregate['stateCounts'], $totalOrders);
			$domesticInternational = $this->getDomesticVsInternational($aggregate['countryCounts'], $baseCountryCode);

			// aggregateOrders() already maintains a bounded, top-N-sorted working
			// set (see trimMultiItemOrders()), so this is a final defensive
			// sort/slice that is a no-op on an already-trimmed set and keeps the
			// exact same result the unbounded sort-then-slice produced.
			$this->trimMultiItemOrders($aggregate['multiItemOrders']);
			$topMultiItemOrders = $aggregate['multiItemOrders'];
			$largestMultiItem = $this->enrichTopMultiItemOrders($topMultiItemOrders);

			$output = [
				'order_count' => $totalOrders,
				// date_range reflects only the orders actually analyzed. When the
				// run is capped by --limit, the scan is oldest-first, so this is
				// the analyzed window (oldest order .. last order reached before
				// the cap) rather than the store's full order history.
				'date_range' => [
					'from' => $aggregate['earliestDate'] ?? '',
					'to' => $aggregate['latestDate'] ?? '',
				],
				'item_count_distribution' => $itemCountDistribution,
				'top_destinations' => $topDestList,
				'domestic_vs_international' => $domesticInternational,
				'largest_multi_item_orders' => $largestMultiItem,
			];

			if ($isDefaultInvocation) {
				set_transient($cacheKey, $output, self::CACHE_EXPIRATION);
			}
		} catch (Throwable $throwable) {
			WP_CLI::error(sprintf('Order analysis failed: %s', $throwable->getMessage()));
			return;
		}

		$this->outputOrders($output, $format);
	}

	/**
	 * Stream completed/processing orders in pages and aggregate shipping metrics.
	 *
	 * Avoids loading the full order set into memory by fetching fixed-size pages
	 * and folding each page into running aggregates. Stops once --limit orders
	 * have been processed (limit <= 0 means unlimited).
	 *
	 * @param int $limit           Maximum orders to process (0 = unlimited)
	 * @param string $since           Only orders created on/after this Y-m-d date (empty = no filter)
	 * @param string $baseCountryCode Two-letter base country code for multi-item collection
	 * @return array{
	 *     orderCount: int,
	 *     itemCountBuckets: array<int, int>,
	 *     countryCounts: array<string, int>,
	 *     stateCounts: array<string, int>,
	 *     multiItemOrders: array<int, array{order_id: int, items: int, product_ids: array<int, int>}>,
	 *     earliestDate: ?string,
	 *     latestDate: ?string,
	 * }
	 */
	private function aggregateOrders(int $limit, string $since, string $baseCountryCode): array
	{
		$itemCountBuckets = [];
		$countryCounts = [];
		$stateCounts = [];
		$multiItemOrders = [];
		$earliestDate = null;
		$latestDate = null;
		$orderCount = 0;

		$page = 1;
		while (true) {
			$pageSize = self::ORDERS_PAGE_SIZE;
			if ($limit > 0) {
				$remaining = $limit - $orderCount;
				if ($remaining <= 0) {
					break;
				}
				$pageSize = min($pageSize, $remaining);
			}

			$queryArgs = [
				'status' => ['completed', 'processing'],
				'limit' => $pageSize,
				'paged' => $page,
				'return' => 'objects',
				'orderby' => 'date',
				'order' => 'ASC',
			];
			if ($since !== '') {
				$queryArgs['date_created'] = '>=' . $since;
			}

			$orders = wc_get_orders($queryArgs);
			if (empty($orders) || !is_array($orders)) {
				break;
			}

			foreach ($orders as $order) {
				$this->foldOrderIntoAggregates(
					$order,
					$itemCountBuckets,
					$countryCounts,
					$stateCounts,
					$multiItemOrders,
					$earliestDate,
					$latestDate
				);
				$orderCount++;
			}

			// Trim the multi-item working set back down to the reported top-N once
			// per page to keep memory bounded regardless of --limit (including
			// --limit=0). For distinct item counts this keeps exactly the same
			// survivors a single final sort-then-slice over the unbounded set
			// would keep. Among orders tied at the top-N cutoff the surviving
			// order may differ from the unbounded slice, which is acceptable for
			// a "largest orders" report.
			$this->trimMultiItemOrders($multiItemOrders);

			if (count($orders) < $pageSize) {
				break;
			}

			$page++;
		}

		return [
			'orderCount' => $orderCount,
			'itemCountBuckets' => $itemCountBuckets,
			'countryCounts' => $countryCounts,
			'stateCounts' => $stateCounts,
			'multiItemOrders' => $multiItemOrders,
			'earliestDate' => $earliestDate,
			'latestDate' => $latestDate,
		];
	}

	/**
	 * Sort multi-item orders by item count and trim to top-N.
	 *
	 * @param array $multiItemOrders
	 * @return void
	 */
	private function trimMultiItemOrders(array &$multiItemOrders): void
	{
		usort($multiItemOrders, static function (array $orderA, array $orderB): int {
			return $orderB['items'] <=> $orderA['items'];
		});
		$multiItemOrders = array_slice($multiItemOrders, 0, self::TOP_MULTI_ITEM_ORDERS);
	}

	/**
	 * Fold a single order's data into the running aggregate arrays.
	 *
	 * @param mixed $order            WooCommerce order object
	 * @param array<int, int> $itemCountBuckets Map of item count => order count (by reference)
	 * @param array<string, int> $countryCounts    Map of country code => order count (by reference)
	 * @param array<string, int> $stateCounts      Map of state => order count (by reference)
	 * @param array<int, array{order_id: int, items: int, product_ids: array<int, int>}> $multiItemOrders  Multi-item orders (by reference)
	 * @param string|null $earliestDate     Earliest Y-m-d seen so far (by reference)
	 * @param string|null $latestDate       Latest Y-m-d seen so far (by reference)
	 * @return void
	 */
	private function foldOrderIntoAggregates(
		$order,
		array &$itemCountBuckets,
		array &$countryCounts,
		array &$stateCounts,
		array &$multiItemOrders,
		?string &$earliestDate,
		?string &$latestDate
	): void {
		$items = $order->get_items();
		$itemCount = count($items);

		if (!isset($itemCountBuckets[$itemCount])) {
			$itemCountBuckets[$itemCount] = 0;
		}
		$itemCountBuckets[$itemCount]++;

		$shippingCountry = $order->get_shipping_country();
		if (!empty($shippingCountry)) {
			if (!isset($countryCounts[$shippingCountry])) {
				$countryCounts[$shippingCountry] = 0;
			}
			$countryCounts[$shippingCountry]++;
		}

		$shippingState = $order->get_shipping_state();
		if (!empty($shippingState)) {
			if (!isset($stateCounts[$shippingState])) {
				$stateCounts[$shippingState] = 0;
			}
			$stateCounts[$shippingState]++;
		}

		if ($itemCount > 1) {
			$productIds = [];
			foreach ($items as $item) {
				$productId = $item->get_product_id();
				if ($productId > 0) {
					$productIds[] = $productId;
				}
			}

			$multiItemOrders[] = [
				'order_id' => $order->get_id(),
				'items' => $itemCount,
				'product_ids' => array_unique($productIds),
			];
		}

		$dateCreated = $order->get_date_created();
		if ($dateCreated !== null) {
			$dateString = $dateCreated->date('Y-m-d');
			if ($earliestDate === null || $dateString < $earliestDate) {
				$earliestDate = $dateString;
			}
			if ($latestDate === null || $dateString > $latestDate) {
				$latestDate = $dateString;
			}
		}
	}

	/**
	 * Count orders by item count and return distribution with percentages.
	 *
	 * @param array<int, int> $itemCountBuckets Map of item count => number of orders
	 * @param int $totalOrders      Total number of orders for percentage calculation
	 * @return array<int, array{items: int, count: int, pct: float}>
	 */
	private function getOrderItemCountDistribution(array $itemCountBuckets, int $totalOrders): array
	{
		ksort($itemCountBuckets);
		$distribution = [];
		foreach ($itemCountBuckets as $itemCount => $count) {
			$distribution[] = [
				'items' => $itemCount,
				'count' => $count,
				'pct' => round(($count / $totalOrders) * 100, 1),
			];
		}

		return $distribution;
	}

	/**
	 * Extract top shipping destinations by state with counts and percentages.
	 *
	 * @param array<string, int> $stateCounts Map of shipping state => order count
	 * @param int $totalOrders Total number of orders for percentage calculation
	 * @return array<int, array{state: string, count: int, pct: float}>
	 */
	private function getTopDestinationsFromCounts(array $stateCounts, int $totalOrders): array
	{
		arsort($stateCounts);
		$topDestList = [];
		$stateSlice = array_slice($stateCounts, 0, self::TOP_DESTINATIONS, true);
		foreach ($stateSlice as $state => $count) {
			$topDestList[] = [
				'state' => $state,
				'count' => $count,
				'pct' => round(($count / $totalOrders) * 100, 1),
			];
		}

		return $topDestList;
	}

	/**
	 * Split order country counts into domestic vs international totals.
	 *
	 * @param array<string, int> $countryCounts   Map of country code => order count
	 * @param string $baseCountryCode Two-letter base country code
	 * @return array{domestic: int, international: int}
	 */
	private function getDomesticVsInternational(array $countryCounts, string $baseCountryCode): array
	{
		// Without a configured base country every order would be misclassified as
		// international, so skip classification and surface the configuration gap.
		if ($baseCountryCode === '') {
			WP_CLI::warning('Store base country (woocommerce_default_country) is not set; skipping domestic/international classification.');
			return ['domestic' => 0, 'international' => 0];
		}

		$domestic = 0;
		$international = 0;
		foreach ($countryCounts as $country => $count) {
			if ($country === $baseCountryCode) {
				$domestic += $count;
			} else {
				$international += $count;
			}
		}

		return ['domestic' => $domestic, 'international' => $international];
	}

	/**
	 * Enrich top multi-item orders with total volume and weight from the database.
	 *
	 * Collapses what used to be one product-meta query per order into a SINGLE
	 * query over the union of every product ID across the (<= TOP_MULTI_ITEM_ORDERS)
	 * selected orders. That query yields one volume/weight row per product, which
	 * is folded into a product_id => {volume, weight} map; each order's totals are
	 * then summed in PHP over its (already de-duplicated) product IDs.
	 *
	 * The per-order values are identical to the previous per-order query: each
	 * order summed its unique product IDs once, with each product's volume =
	 * length * width * height and missing meta coalesced to 0. Summing the same
	 * per-product values in PHP reproduces the same totals (volume/weight are
	 * additive, so per-product-then-sum equals the old in-SQL SUM over the same
	 * unique IDs).
	 *
	 * @param array<int, array{order_id: int, items: int, product_ids: array<int, int>}> $topMultiItemOrders Pre-sorted top multi-item orders
	 * @return array<int, array{order_id: int, items: int, total_volume: float, total_weight: float}>
	 */
	private function enrichTopMultiItemOrders(array $topMultiItemOrders): array
	{
		$productVolumeWeightMap = $this->buildProductVolumeWeightMap($topMultiItemOrders);

		$enrichedOrders = [];
		foreach ($topMultiItemOrders as $multiItemOrder) {
			$totalVolume = 0.0;
			$totalWeight = 0.0;
			foreach ($multiItemOrder['product_ids'] as $productId) {
				if (isset($productVolumeWeightMap[$productId])) {
					$totalVolume += $productVolumeWeightMap[$productId]['volume'];
					$totalWeight += $productVolumeWeightMap[$productId]['weight'];
				}
			}

			$enrichedOrders[] = [
				'order_id' => $multiItemOrder['order_id'],
				'items' => $multiItemOrder['items'],
				'total_volume' => round($totalVolume, 2),
				'total_weight' => round($totalWeight, 2),
			];
		}

		return $enrichedOrders;
	}

	/**
	 * Build a product_id => {volume, weight} map for the given orders in ONE query.
	 *
	 * Gathers the union of product IDs across all supplied orders and fetches
	 * each product's volume (length * width * height) and weight via a single
	 * wp_postmeta query, coalescing missing meta to 0 exactly as the previous
	 * per-order query did. GROUP BY post_id collapses the join to one row per
	 * product so the values stay per-product (the per-order SUM is done in PHP).
	 *
	 * Product meta queries via wp_postmeta remain valid -- products stay in
	 * wp_posts regardless of HPOS.
	 *
	 * @param array<int, array{order_id: int, items: int, product_ids: array<int, int>}> $orders Orders whose product IDs to look up
	 * @return array<int, array{volume: float, weight: float}> Map keyed by product ID
	 */
	private function buildProductVolumeWeightMap(array $orders): array
	{
		global $wpdb;

		$productIds = [];
		foreach ($orders as $order) {
			foreach ($order['product_ids'] as $productId) {
				$productIds[(int) $productId] = true;
			}
		}

		if (empty($productIds)) {
			return [];
		}

		$productIdList = implode(',', array_map('intval', array_keys($productIds)));
		// phpcs:ignore Generic.Files.LineLength.TooLong -- SQL volume calculation
		$volumeCalc = 'COALESCE(NULLIF(pm_l.meta_value, \'\'), 0) * COALESCE(NULLIF(pm_w.meta_value, \'\'), 0) * COALESCE(NULLIF(pm_h.meta_value, \'\'), 0)';
		$sql = "SELECT p.ID AS product_id,
				{$volumeCalc} AS volume,
				COALESCE(NULLIF(pm_wt.meta_value, ''), 0) AS weight
			FROM {$wpdb->posts} p
			LEFT JOIN {$wpdb->postmeta} pm_l ON p.ID = pm_l.post_id AND pm_l.meta_key = '_length'
			LEFT JOIN {$wpdb->postmeta} pm_w ON p.ID = pm_w.post_id AND pm_w.meta_key = '_width'
			LEFT JOIN {$wpdb->postmeta} pm_h ON p.ID = pm_h.post_id AND pm_h.meta_key = '_height'
			LEFT JOIN {$wpdb->postmeta} pm_wt ON p.ID = pm_wt.post_id AND pm_wt.meta_key = '_weight'
			WHERE p.ID IN ({$productIdList})
			GROUP BY p.ID";
		$rows = $wpdb->get_results($sql, ARRAY_A);

		$map = [];
		if (is_array($rows)) {
			foreach ($rows as $row) {
				$map[(int) $row['product_id']] = [
					'volume' => (float) $row['volume'],
					'weight' => (float) $row['weight'],
				];
			}
		}

		return $map;
	}

	/**
	 * Output orders results in the requested format.
	 *
	 * @param array<string, mixed> $output Orders data
	 * @param string $format Output format
	 * @return void
	 */
	private function outputOrders(array $output, string $format): void
	{
		if ($format === 'json') {
			WP_CLI::log($this->encodeJson($output));
			return;
		}

		if (isset($output['message'])) {
			WP_CLI::log($output['message']);
			return;
		}

		WP_CLI::log('');
		WP_CLI::log(sprintf('Order Count: %d', $output['order_count']));
		WP_CLI::log(sprintf('Date Range: %s to %s', $output['date_range']['from'], $output['date_range']['to']));

		if (!empty($output['item_count_distribution'])) {
			WP_CLI::log('');
			WP_CLI::log('Item Count Distribution:');
			$rows = [];
			foreach ($output['item_count_distribution'] as $item) {
				$rows[] = ['Items' => (string) $item['items'], 'Count' => (string) $item['count'], 'Pct' => $item['pct'] . '%'];
			}
			format_items('table', $rows, ['Items', 'Count', 'Pct']);
		}

		if (!empty($output['top_destinations'])) {
			WP_CLI::log('');
			WP_CLI::log('Top Destinations:');
			$rows = [];
			foreach ($output['top_destinations'] as $item) {
				$rows[] = ['State' => $item['state'], 'Count' => (string) $item['count'], 'Pct' => $item['pct'] . '%'];
			}
			format_items('table', $rows, ['State', 'Count', 'Pct']);
		}

		$domestic = $output['domestic_vs_international']['domestic'];
		$international = $output['domestic_vs_international']['international'];
		WP_CLI::log('');
		WP_CLI::log(sprintf('Domestic: %d, International: %d', $domestic, $international));
	}

	/**
	 * Calculate size distribution categories based on volume.
	 *
	 * @param array<int, array<string, mixed>> $volumes       Product volume data
	 * @param string $dimensionUnit Store dimension unit
	 * @return array<int, array<string, mixed>>
	 */
	private function calculateSizeDistribution(array $volumes, string $dimensionUnit): array
	{
		$total = count($volumes);
		if ($total === 0) {
			return [];
		}

		$isMetric = ($dimensionUnit === 'cm' || $dimensionUnit === 'm');

		$thresholds = $isMetric ? self::SIZE_THRESHOLDS_METRIC : self::SIZE_THRESHOLDS_IMPERIAL;
		$unitLabel = $isMetric ? 'cu cm' : 'cu in';
		$tiny = $thresholds['tiny'];
		$small = $thresholds['small'];
		$medium = $thresholds['medium'];
		$large = $thresholds['large'];

		$categories = [
			['category' => 'tiny', 'threshold' => sprintf('< %s %s', $tiny, $unitLabel), 'min' => 0, 'max' => $tiny],
			['category' => 'small', 'threshold' => sprintf('%s-%s %s', $tiny, $small, $unitLabel), 'min' => $tiny, 'max' => $small],
			['category' => 'medium', 'threshold' => sprintf('%s-%s %s', $small, $medium, $unitLabel), 'min' => $small, 'max' => $medium],
			['category' => 'large', 'threshold' => sprintf('%s-%s %s', $medium, $large, $unitLabel), 'min' => $medium, 'max' => $large],
			['category' => 'oversized', 'threshold' => sprintf('> %s %s', $large, $unitLabel), 'min' => $large, 'max' => PHP_FLOAT_MAX],
		];

		$distribution = [];
		foreach ($categories as $category) {
			$count = 0;
			foreach ($volumes as $item) {
				$volume = (float) $item['volume'];
				if ($volume >= $category['min'] && $volume < $category['max']) {
					$count++;
				}
			}
			$distribution[] = [
				'category' => $category['category'],
				'threshold' => $category['threshold'],
				'count' => $count,
				'pct' => round(($count / $total) * 100, 1),
			];
		}

		return $distribution;
	}

	// ---- Cache invalidation ----

	/**
	 * Register WP hooks that clear the cached data when products change.
	 *
	 * @return void
	 */
	private function registerCacheInvalidation(): void
	{
		$pluginId = $this->pluginId;

		$invalidate = function () use ($pluginId): void {
			self::clearCachedData($pluginId);
		};

		add_action('save_post_product', $invalidate);
		add_action('save_post_product_variation', $invalidate);
		add_action('woocommerce_update_product', $invalidate);
		add_action('woocommerce_update_product_variation', $invalidate);
		add_action('woocommerce_new_product', $invalidate);
		add_action('woocommerce_new_product_variation', $invalidate);
		add_action('woocommerce_product_set_visibility', $invalidate);
	}

	/**
	 * Delete all cached transients for product data.
	 *
	 * @param string $pluginId Plugin identifier
	 * @return void
	 */
	private static function clearCachedData(string $pluginId): void
	{
		foreach (self::CACHE_KEYS as $key) {
			delete_transient($pluginId . '_' . $key);
		}
	}
}
