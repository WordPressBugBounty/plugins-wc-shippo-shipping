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

namespace OneTeamSoftware\WC\Shipping\Builder;

use OneTeamSoftware\Logger\LoggerInterface;

class ShipmentBuilder implements BuilderInterface
{
	private LoggerInterface $logger;

	private AddressBuilder $addressBuilder;

	private ParcelBuilder $parcelBuilder;

	private FormSettingsBuilder $formSettingsBuilder;

	/**
	 * constructor
	 *
	 * @param LoggerInterface $logger
	 * @param AddressBuilder $addressBuilder
	 * @param ParcelBuilder $parcelBuilder
	 * @param FormSettingsBuilder $formSettingsBuilder
	 */
	public function __construct(
		LoggerInterface $logger,
		AddressBuilder $addressBuilder,
		ParcelBuilder $parcelBuilder,
		FormSettingsBuilder $formSettingsBuilder
	) {
		$this->logger = $logger;
		$this->addressBuilder = $addressBuilder;
		$this->parcelBuilder = $parcelBuilder;
		$this->formSettingsBuilder = $formSettingsBuilder;
	}

	/**
	 * returns shipment array
	 *
	 * @param array $data
	 * @return array
	 */
	public function build(array $data): array
	{
		$this->logger->debug(__FILE__, __LINE__, 'build, data: %s', print_r($data, true));

		$validateAddress = filter_var($data['validateAddress'] ?? false, FILTER_VALIDATE_BOOLEAN);

		$destination = $this->addressBuilder->build(
			array_merge(
				['validate_address' => $validateAddress,],
				$data['destination'] ?? []
			)
		);
		if (empty($destination)) {
			$this->logger->debug(__FILE__, __LINE__, 'Destination is blank, so we can not continue');
			return [];
		}

		// Use existing parcels if available (from parcel packer), otherwise build new parcel
		if (!empty($data['parcels']) && is_array($data['parcels'])) {
			// Build each parcel to ensure proper nested structure (dimensions, weight)
			// Merge shipment-level defaults into parcel data for ItemAlterer
			$parcels = [];
			foreach ($data['parcels'] as $parcelData) {
				// Merge shipment-level defaults that ItemAlterer needs
				$parcelData = array_merge([
					'defaultCountryOfOrigin' => $data['defaultCountryOfOrigin'] ?? '',
					'defaultTariff' => $data['defaultTariff'] ?? '',
					'defaultManufacturer' => $data['defaultManufacturer'] ?? '',
					'defaultManufacturerName' => $data['defaultManufacturerName'] ?? '',
					'defaultManufacturerAddress1' => $data['defaultManufacturerAddress1'] ?? '',
					'defaultManufacturerAddress2' => $data['defaultManufacturerAddress2'] ?? '',
					'defaultManufacturerCity' => $data['defaultManufacturerCity'] ?? '',
					'defaultManufacturerProvinceCode' => $data['defaultManufacturerProvinceCode'] ?? '',
					'defaultManufacturerPostalCode' => $data['defaultManufacturerPostalCode'] ?? '',
					'defaultManufacturerCountryCode' => $data['defaultManufacturerCountryCode'] ?? '',
					'currency' => $data['currency'] ?? '',
					'dimension_unit' => $data['dimension_unit'] ?? '',
					'weight_unit' => $data['weight_unit'] ?? '',
				], $parcelData);

				// WHY: If package type is forced at shipment level, apply to each parcel
				// eg. ShipmentMetaBox can send it at shipment level
				if (!empty($data['package_type'])) {
					$parcelData['type'] = $data['package_type'];
				}

				$parcel = $this->parcelBuilder->build($parcelData);
				if (!empty($parcel)) {
					$parcels[] = $parcel;
				}
			}

			if (empty($parcels)) {
				$this->logger->debug(__FILE__, __LINE__, 'No valid parcels found');
				return [];
			}
		} else {
			$parcel = $this->parcelBuilder->build($data);

			if (empty($parcel)) {
				$this->logger->debug(__FILE__, __LINE__, 'Parcel is blank, so we can not contunue');
				return [];
			}

			$parcels = [$parcel];
		}

		$shipment = [];
		$shipment['settings'] = $this->formSettingsBuilder->build($data);
		$shipment['ship_date'] = $data['ship_date'] ?? null;
		$shipment['sandbox'] = $data['sandbox'] ?? false;
		$shipment['shipment_id'] = $data['id'] ?? ($data['shipment_id'] ?? '');
		$shipment['carriers'] = $data['carriers'] ?? [];
		$shipment['service'] = $data['service'] ?? '';
		$shipment['validate_address'] = $validateAddress;

		if (filter_var($data['return_address']['enabled'] ?? 'no', FILTER_VALIDATE_BOOLEAN)) {
			$shipment['return_address'] = $this->addressBuilder->build($data['return_address'] ?? []);
		}

		$shipment['origin'] = $this->addressBuilder->build($data['origin'] ?? []);
		$shipment['destination'] = $destination;
		$shipment['parcels'] = $parcels;
		$shipment['store'] = $data['store'] ?? '';
		$shipment['warehouse'] = $data['warehouse'] ?? '';
		$shipment['label_format'] = $data['label_format'] ?? '';
		$shipment['description'] = $data['description'] ?? ($data['defaultShipmentDescription'] ?? '');
		$shipment['content_type'] = $data['contents'] ?? ($data['defaultContents'] ?? '');
		$shipment['return'] = filter_var($data['return'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$shipment['saturday_delivery'] = filter_var($data['saturday_delivery'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$shipment['hold_for_pickup'] = filter_var($data['hold_for_pickup'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$shipment['machinable'] = filter_var($data['machinable'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$shipment['insurance'] = filter_var($data['insurance'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$shipment['signature'] = filter_var($data['signature'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$shipment['signature_type'] = $data['signature_type'] ?? '';
		$shipment['cod'] = filter_var($data['cod'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$shipment['cod_method'] = $data['cod_method'] ?? '';
		$shipment['cod_amount'] = $data['cod_amount'] ?? 0.0;
		$shipment['alcohol'] = filter_var($data['alcohol'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$shipment['dry_ice'] = filter_var($data['dryIce'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$shipment['export_orders'] = filter_var($data['exportOrders'] ?? false, FILTER_VALIDATE_BOOLEAN);
		$shipment['media_mail'] = $data['mediaMail'] ?? 'exclude';
		$shipment['order_id'] = $data['order_id'] ?? 0;
		$shipment['order_number'] = $data['order_number'] ?? '';
		$shipment['external_order_id'] = $data['external_order_id'] ?? '';
		$shipment['value'] = $data['value'] ?? 0.0;
		$shipment['currency'] = $data['currency'] ?? '';

		$this->logger->debug(__FILE__, __LINE__, 'Shipment: %s', print_r($shipment, true));

		return $shipment;
	}
}
