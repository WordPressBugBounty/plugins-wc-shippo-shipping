<?php

declare(strict_types=1);

namespace OneTeamSoftware\WC\Shipping\CLI;

use OneTeamSoftware\WC\Shipping\Plugin;
use OneTeamSoftware\WC\Shipping\Service\StatusService;

/**
 * Shows the current status of the shipping plugin.
 *
 * Default command when no subcommand is specified. Displays plugin version,
 * carrier name, sandbox mode, debug mode, cache status, live rates status,
 * origin address, shipping method instance count, and multi-vendor platform detection.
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
 *     # Show plugin status
 *     wp wc-shippo-shipping status
 *
 *     # Show status as JSON
 *     wp wc-shippo-shipping status --format=json
 */
class StatusCommand extends AbstractCommand
{
	/**
	 * Collects the data; this command only formats it.
	 */
	private StatusService $statusService;

	/**
	 * @param Plugin $plugin The carrier plugin instance.
	 */
	public function __construct(Plugin $plugin)
	{
		parent::__construct($plugin);

		$this->statusService = new StatusService($plugin);
	}

	/**
	 * Show the current plugin status.
	 *
	 * @param array<int, string> $args      positional arguments
	 * @param array<string, mixed> $assocArgs associative arguments
	 * @return void
	 */
	public function __invoke(array $args, array $assocArgs): void
	{
		$format = $this->resolveFormat($assocArgs, self::SUPPORTED_FORMATS);
		$settings = $this->plugin->getSettings();

		$data = $this->statusService->collectStatusData($settings);

		$this->outputKeyValue($data, $format);
	}
}
