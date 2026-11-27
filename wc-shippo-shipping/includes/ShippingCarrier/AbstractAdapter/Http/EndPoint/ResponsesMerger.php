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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint;

use OneTeamSoftware\ArrayMerger\ArrayRecursiveDistinctMerger;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\Utils;
use Throwable;

class ResponsesMerger
{
	protected LoggerInterface $logger;

	protected ArrayRecursiveDistinctMerger $arrayMerger;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 */
	public function __construct(LoggerInterface $logger)
	{
		$this->logger = $logger;
		$this->arrayMerger = new ArrayRecursiveDistinctMerger();
	}

	/**
	 * Merges multiple response promises into a single response promise.
	 *
	 * Uses Utils::settle so every promise is awaited regardless of outcome: one
	 * rejected promise (a carrier or package request that failed) cannot void the
	 * whole merge. Fulfilled responses are recursively merged; rejected ones are
	 * dropped and their failures surfaced in the merged response's `messages`
	 * (plain strings, the framework convention), so working carriers' data still
	 * comes through and the caller can see what failed.
	 *
	 * @param array<PromiseInterface> $promises
	 * @return PromiseInterface
	 */
	public function merge(array $promises): PromiseInterface
	{
		return Utils::settle($promises)->then(
			function (array $settled): array {
				return $this->mergeSettledResults($settled);
			}
		);
	}

	/**
	 * Reduces the settled promise results into a single merged response.
	 *
	 * Fulfilled results are merged in order; rejected results are collected as
	 * human-readable failure messages and appended to the merged response.
	 *
	 * @param array $settled results as returned by Utils::settle, each with a `state` key
	 * @return array<string, mixed>
	 */
	private function mergeSettledResults(array $settled): array
	{
		$mergedResponse = [];
		$failureMessages = [];

		foreach ($settled as $key => $result) {
			if ($this->isFulfilled($result)) {
				$mergedResponse = $this->mergeResponse($mergedResponse, $this->extractValue($result));
				continue;
			}

			$failureMessages[] = $this->buildFailureMessage($key, $result);
		}

		return $this->withFailureMessages($mergedResponse, $failureMessages);
	}

	/**
	 * Returns true when a settled result represents a fulfilled promise.
	 *
	 * @param mixed $result one settled result entry
	 * @return bool
	 */
	private function isFulfilled($result): bool
	{
		return is_array($result) && ($result['state'] ?? '') === PromiseInterface::FULFILLED;
	}

	/**
	 * Extracts the fulfilled promise's value as an array, defaulting to empty.
	 *
	 * @param array $result a fulfilled settled result entry
	 * @return array<string, mixed>
	 */
	private function extractValue(array $result): array
	{
		$value = $result['value'] ?? [];

		return is_array($value) ? $value : [];
	}

	/**
	 * Merges a single fulfilled response into the accumulator, logging it for debugging.
	 *
	 * @param array<string, mixed> $mergedResponse the running merged response
	 * @param array<string, mixed> $response       the fulfilled response to fold in
	 * @return array<string, mixed>
	 */
	private function mergeResponse(array $mergedResponse, array $response): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'Merge Response: %s', print_r($response, true));

		return $this->arrayMerger->merge($mergedResponse, $response);
	}

	/**
	 * Builds a human-readable failure message for a rejected promise, logging a warning.
	 *
	 * @param int|string $key    the promise key (e.g. carrier prefix or package index)
	 * @param mixed      $result the rejected settled result entry
	 * @return string
	 */
	private function buildFailureMessage($key, $result): string
	{
		$reason = is_array($result) ? ($result['reason'] ?? null) : null;
		$message = $reason instanceof Throwable ? $reason->getMessage() : (string) $reason;

		$this->logger->warning(
			__FILE__,
			__LINE__,
			'Merge dropping rejected promise for "%s": %s',
			(string) $key,
			$message
		);

		return sprintf('Carrier "%s" request failed: %s', (string) $key, $message);
	}

	/**
	 * Appends rejected-carrier failure messages to the merged response, preserving any
	 * messages already present in fulfilled responses.
	 *
	 * @param array<string, mixed> $mergedResponse
	 * @param array<int, string>   $failureMessages
	 * @return array<string, mixed>
	 */
	private function withFailureMessages(array $mergedResponse, array $failureMessages): array
	{
		if (empty($failureMessages)) {
			return $mergedResponse;
		}

		$existingMessages = isset($mergedResponse['messages']) && is_array($mergedResponse['messages'])
			? $mergedResponse['messages']
			: [];
		$mergedResponse['messages'] = array_merge($existingMessages, $failureMessages);

		return $mergedResponse;
	}
}
