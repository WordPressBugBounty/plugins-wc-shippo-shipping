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
	 * What replaces a credential in the debug log.
	 *
	 * @var string
	 */
	private const REDACTED = '[REDACTED]';

	/**
	 * Bodies above this size (base64 labels, PDFs) are logged as their size only:
	 * scanning them costs more than they are worth in a debug log.
	 *
	 * @var int
	 */
	private const MAXIMUM_REDACTED_BODY_BYTES = 65536;

	/**
	 * Name fragments that mark a header or field as a credential, compared
	 * against the name lowercased with '-' and '_' removed (API-Key, api_key and
	 * apiKey all become "apikey"). The debug log is shipped in support bundles,
	 * so carrier credentials must never reach it (#732).
	 *
	 * @var array<string>
	 */
	private const CREDENTIAL_NAME_FRAGMENTS = [
		'authorization',
		'password',
		'passwd',
		'secret',
		'token',
		'apikey',
		'accesskey',
		'privatekey',
		'licensekey',
		'cookie',
	];

	/**
	 * @var GuzzleClientInterface
	 */
	protected GuzzleClientInterface $httpClient;

	/**
	 * @var LoggerInterface
	 */
	protected LoggerInterface $logger;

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
		$this->logger->debug(__FILE__, __LINE__, 'sendAsync, method: %s, uri: %s, headers: %s, body: %s', $method, $this->redactQueryParameters($uri), print_r($this->redactHeaders($headers), true), $this->redactBody($body));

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
		$this->logger->debug(__FILE__, __LINE__, 'Response code: %d, contents: %s', $statusCode, (ctype_print($contents) ? $this->redactBody($contents) : 'binary contents'));

		return $responseHandler->getResponse($contents, $statusCode);
	}

	/**
	 * returns headers with credential values replaced
	 *
	 * @param array<mixed> $headers
	 * @return array<mixed>
	 */
	private function redactHeaders(array $headers): array
	{
		foreach ($headers as $name => $value) {
			if ($this->isCredentialName((string) $name)) {
				$headers[$name] = self::REDACTED;
			}
		}

		return $headers;
	}

	/**
	 * returns a request or response body with credential values replaced, for
	 * the JSON, form-encoded and XML bodies the carrier adapters exchange
	 *
	 * @param string $body
	 * @return string
	 */
	private function redactBody(string $body): string
	{
		if (strlen($body) > self::MAXIMUM_REDACTED_BODY_BYTES) {
			return '[' . strlen($body) . ' bytes, not logged]';
		}

		$decoded = json_decode($body, true);
		if (is_array($decoded)) {
			return (string) json_encode($this->redactArray($decoded), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		}

		if (preg_match('/^[^\s<{]+=[^\s]*$/', $body) === 1) {
			parse_str($body, $fields);

			return http_build_query($this->redactArray($fields));
		}

		$redacted = preg_replace_callback(
			'/<([A-Za-z0-9_:.-]+)(\s[^>]*)?>(<!\[CDATA\[.*?\]\]>|[^<]*)<\/\1>/s',
			function (array $matches): string {
				if (!$this->isCredentialName($matches[1])) {
					return $matches[0];
				}

				return '<' . $matches[1] . $matches[2] . '>' . self::REDACTED . '</' . $matches[1] . '>';
			},
			$body
		);
		if ($redacted !== null) {
			$redacted = preg_replace_callback(
				'/([A-Za-z0-9_:.-]+)(\s*=\s*)(["\'])([^"\'\r\n]*)\3/',
				function (array $matches): string {
					if (!$this->isCredentialName($matches[1])) {
						return $matches[0];
					}

					return $matches[1] . $matches[2] . $matches[3] . self::REDACTED . $matches[3];
				},
				$redacted
			);
		}

		if ($redacted !== null) {
			// JSON that did not decode (Guzzle truncates the body in exception
			// messages): redact "name":"value" pairs textually.
			$redacted = preg_replace_callback(
				'/"([^"\\\\]+)"(\s*:\s*)"((?:[^"\\\\]|\\\\.)*)("?)/',
				function (array $matches): string {
					if (!$this->isCredentialName($matches[1])) {
						return $matches[0];
					}

					return '"' . $matches[1] . '"' . $matches[2] . '"' . self::REDACTED . $matches[4];
				},
				$redacted
			);
		}

		return $redacted ?? '[body not logged: redaction failed, preg error ' . preg_last_error() . ']';
	}

	/**
	 * returns text with credential query parameters (?api_key=... / &token=...) replaced
	 *
	 * @param string $text
	 * @return string
	 */
	private function redactQueryParameters(string $text): string
	{
		$redacted = preg_replace_callback(
			'/([?&])([^=&\s#]+)=([^&\s#]*)/',
			function (array $matches): string {
				return $this->isCredentialName(urldecode($matches[2])) ? $matches[1] . $matches[2] . '=' . self::REDACTED : $matches[0];
			},
			$text
		);

		return $redacted ?? '[not logged: redaction failed, preg error ' . preg_last_error() . ']';
	}

	/**
	 * returns a decoded body with credential values replaced, at any depth
	 *
	 * @param array<mixed> $fields
	 * @return array<mixed>
	 */
	private function redactArray(array $fields): array
	{
		foreach ($fields as $name => $value) {
			if (is_string($name) && $this->isCredentialName($name)) {
				$fields[$name] = self::REDACTED;
			} elseif (is_array($value)) {
				$fields[$name] = $this->redactArray($value);
			}
		}

		return $fields;
	}

	/**
	 * returns true when a header or field name carries a credential
	 *
	 * @param string $name
	 * @return bool
	 */
	private function isCredentialName(string $name): bool
	{
		$normalizedName = str_replace(['-', '_'], '', strtolower($name));
		if ($normalizedName === 'key') {
			return true;
		}

		foreach (self::CREDENTIAL_NAME_FRAGMENTS as $fragment) {
			if (strpos($normalizedName, $fragment) !== false) {
				return true;
			}
		}

		return false;
	}

	/**
	 * returns response with error messages
	 *
	 * @param GuzzleException $httpException
	 * @return array
	 */
	private function getErrorResponse(GuzzleException $httpException): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'Exception: %s', $this->redactQueryParameters($this->redactBody($httpException->getMessage())));

		$newResponse = [];
		$newResponse['messages'][] = $httpException->getMessage();

		return $newResponse;
	}
}
