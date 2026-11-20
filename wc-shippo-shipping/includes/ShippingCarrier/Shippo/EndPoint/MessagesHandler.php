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

namespace OneTeamSoftware\ShippingCarrier\Shippo\EndPoint;

use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\MessagesHandlerInterface;

class MessagesHandler implements MessagesHandlerInterface
{
	/**
	 * returns processed array of messages
	 *
	 * @param array $response
	 * @return array
	 */
	public function getMessages(array $response): array
	{
		$messages = [];

		if (false === empty($response['detail'])) {
			$messages[] = $response['detail'];
		}
		if (false === empty($response['__all__']) && is_array($response['__all__'])) {
			$messages = array_merge($messages, $this->getErrorMessages($response['__all__']));
		}
		if (false === empty($response['messages']) && is_array($response['messages'])) {
			$messages = array_merge($messages, $this->getErrorMessages($response['messages']));
		}
		if (false === empty($response['message']) && is_array($response['message'])) {
			$messages = array_merge($messages, $this->getErrorMessages($response['message']));
		}
		if (false === empty($response['errors']) && is_array($response['errors'])) {
			$messages = array_merge($messages, $this->getErrorMessages($response['errors']));
		}

		// If no messages found at root level, search recursively in nested structures
		if (empty($messages)) {
			$messages = $this->searchNestedMessages($response);
		}

		return $messages;
	}

	/**
	 * returns error message
	 *
	 * @param array $errors
	 * @return array
	 */
	private function getErrorMessages(array $errors): array
	{
		$messages = [];

		foreach ($errors as $error) {
			if (isset($error['message'])) {
				$messages[] = $error['message'];
			} elseif (isset($error['text'])) {
				$messages[] = $error['text'];
			} elseif (is_string($error)) {
				// Handle the case where error is just a string message
				$messages[] = $error;
			} elseif (is_array($error)) {
				$messages = array_merge($messages, $this->getErrorMessages($error));
			}
		}

		return $messages;
	}

	/**
	 * recursively searches for messages in nested arrays
	 *
	 * @param array $array
	 * @return array
	 */
	private function searchNestedMessages(array $array): array
	{
		$messages = [];

		foreach ($array as $key => $value) {
			if (is_array($value)) {
				// Check for known message keys at this level
				if ($key === '__all__' && is_array($value)) {
					$messages = array_merge($messages, $this->getErrorMessages($value));
				} elseif ($key === 'messages' && is_array($value)) {
					$messages = array_merge($messages, $this->getErrorMessages($value));
				} elseif ($key === 'message' && is_array($value)) {
					$messages = array_merge($messages, $this->getErrorMessages($value));
				} elseif ($key === 'errors' && is_array($value)) {
					$messages = array_merge($messages, $this->getErrorMessages($value));
				} else {
					// Continue searching recursively
					$messages = array_merge($messages, $this->searchNestedMessages($value));
				}
			}
		}

		return $messages;
	}
}
