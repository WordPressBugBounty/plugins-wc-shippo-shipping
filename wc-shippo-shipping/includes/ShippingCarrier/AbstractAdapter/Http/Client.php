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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http;

use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\Packages\GuzzleHttp\ClientInterface as GuzzleClientInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Exception\GuzzleException;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Psr7\Request as HttpRequest;
use Psr\Http\Message\ResponseInterface;

class Client implements ClientInterface
{
	/**
	 * @var GuzzleClientInterface
	 */
	protected $httpClient;

	/**
	 * @var LoggerInterface
	 */
	protected $logger;

	/**
	 * constructor
	 *
	 * @param GuzzleClientInterface $httpClient
	 * @param LoggerInterface $logger
	 */
	public function __construct(GuzzleClientInterface $httpClient, LoggerInterface $logger)
	{
		$this->httpClient = $httpClient;
		$this->logger = $logger;
	}

	/**
	 * sends async request with a given response handler and returns a promise to it
	 *
	 * @param RequestInterface $request
	 * @param ResponseHandlerInterface $responseHandler
	 * @return PromiseInterface
	 */
	public function sendAsync(RequestInterface $request, ResponseHandlerInterface $responseHandler): PromiseInterface
	{
		$method = $request->getMethod();
		$uri = $request->getUri();
		$headers = $request->getHeaders();
		$body = $request->getBody();

		// @codingStandardsIgnoreLine
		$this->logger->debug(__FILE__, __LINE__, 'sendAsync, method: %s, uri: %s, headers: %s, body: %s', $method, $uri, print_r($headers, true), $body);

		$httpRequest = new HttpRequest(
			$method,
			$uri,
			$headers,
			$body
		);

		$promise = $this->httpClient->sendAsync($httpRequest);
		$promise = $promise->then(
			function (ResponseInterface $httpResponse) use ($responseHandler) {
				return $this->getResponse($httpResponse, $responseHandler);
			},
			function (GuzzleException $httpException) {
				return $this->getErrorResponse($httpException);
			}
		);

		return $promise;
	}

	/**
	 * processes response with a given handler and returns array
	 *
	 * @param ResponseInterface $httpResponse
	 * @param ResponseHandlerInterface $responseHandler
	 * @return array
	 */
	private function getResponse(ResponseInterface $httpResponse, ResponseHandlerInterface $responseHandler): array
	{
		$contents = $httpResponse->getBody()->getContents();
		$statusCode = $httpResponse->getStatusCode();

		// @codingStandardsIgnoreLine
		$this->logger->debug(__FILE__, __LINE__, 'Response code: %d, contents: %s', $statusCode, (ctype_print($contents) ? $contents : 'binary contents'));

		return $responseHandler->getResponse($contents, $statusCode);
	}

	/**
	 * returns response with error messages
	 *
	 * @param GuzzleException $httpException
	 * @return array
	 */
	private function getErrorResponse(GuzzleException $httpException): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'Exception: %s', print_r($httpException, true));

		$newResponse = [];
		$newResponse['messages'][] = $httpException->getMessage();

		return $newResponse;
	}
}
