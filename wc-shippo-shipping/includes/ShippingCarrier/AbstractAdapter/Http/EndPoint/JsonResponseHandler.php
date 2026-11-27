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

class JsonResponseHandler extends AbstractResponseHandler
{
	/**
	 * returns processed Json response
	 *
	 * @param string $contents
	 * @param int $statusCode
	 * @return array
	 */
	public function getResponse(string $contents, int $statusCode): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'Response: %s', (string)$contents);

		$newResponse = [
			'code' => $statusCode,
		];

		$response = json_decode($contents, true) ?? [];
		$messages = $this->messagesHandler->getMessages($response);
		if (false === empty($messages)) {
			$newResponse['messages'] = $messages;
		} elseif (500 === $statusCode) {
			$newResponse['messages'][] = 'Internal Server Error';
		}

		$newResponse += $this->endPoint->getResponse($response);

		return $newResponse;
	}
}
