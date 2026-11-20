<?php

declare(strict_types=1);

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint;

class NotFoundEndPoint extends AbstractEndPoint
{
	/**
	 * returns true when EndPoint can be used
	 *
	 * @return boolean
	 */
	public function canUse(): bool
	{
		$this->logger->debug(__FILE__, __LINE__, 'Unable to use NotFoundEndPoint');

		return false;
	}

	/**
	 * returns HTTP method
	 *
	 * @return string
	 */
	public function getMethod(): string
	{
		return 'GET';
	}

	/**
	 * return HTTP path
	 *
	 * @return string
	 */
	public function getRoute(): string
	{
		$this->logger->debug(__FILE__, __LINE__, 'NotFoundEndPoint has no route');

		return '';
	}

	/**
	 * returns array with data for HTTP POST
	 *
	 * @return array
	 */
	public function getPostData(): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'NotFoundEndPoint has no post data');

		return [];
	}

	/**
	 * returns processed response
	 *
	 * @param array $response
	 * @return array
	 */
	public function getResponse(array $response): array
	{
		return [];
	}
}
