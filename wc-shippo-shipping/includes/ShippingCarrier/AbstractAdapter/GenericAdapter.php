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

namespace OneTeamSoftware\ShippingCarrier\AbstractAdapter;

use OneTeamSoftware\Cache\CacheInterface;
use OneTeamSoftware\Cache\KeyGeneratorInterface;
use OneTeamSoftware\ClassNameFinder\ClassNameFinder;
use OneTeamSoftware\Logger\LoggerInterface;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\Promise;
use OneTeamSoftware\Packages\GuzzleHttp\Promise\PromiseInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\EndPointFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\Executor\ExecutorFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\MessagesHandlerFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\EndPoint\TypeValuesLoader;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Form\Form;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Form\FormInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\ClientInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\RequestExecutor;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\RequestFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Http\EndPoint\ResponseHandlerFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Collection;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\DictionaryFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Features;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\FeaturesInterface;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\AddressFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\DimensionsArrayBuilder;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\DimensionsFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\ItemFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\ParcelFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\ParcelsFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\WeightArrayBuilder;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Payload\WeightFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\PayloadFactory;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\Types;
use OneTeamSoftware\ShippingCarrier\AbstractAdapter\Type\TypesInterface;
use OneTeamSoftware\UnitConverter\DimensionConverter;
use OneTeamSoftware\UnitConverter\WeightConverter;

class GenericAdapter implements AdapterInterface
{
	/**
	 * @var integer
	 */
	private const TYPEVALUES_DEFAULT_CACHE_EXPIRES_AFTER = 60;

	/**
	 * @var integer
	 */
	private const TYPEVALUES_SUCCESS_CACHE_EXPIRES_AFTER = -1;

	/**
	 * @var string
	 */
	protected string $adapterName;

	/**
	 * @var string
	 */
	protected string $textDomain;

	/**
	 * @var string
	 */
	protected string $name;

	/**
	 * @var ClientInterface
	 */
	protected ClientInterface $client;

	/**
	 * @var LoggerInterface
	 */
	protected LoggerInterface $logger;

	/**
	 * @var KeyGeneratorInterface
	 */
	protected KeyGeneratorInterface $keyGenerator;

	/**
	 * @var CacheInterface
	 */
	protected CacheInterface $cache;

	/**
	 * @var TypesInterface
	 */
	protected TypesInterface $types;

	/**
	 * @var FeaturesInterface
	 */
	protected FeaturesInterface $features;

	/**
	 * @var FormInterface
	 */
	protected FormInterface $form;

	/**
	 * @var ClassNameFinder
	 */
	protected ClassNameFinder $classNameFinder;

	/**
	 * @var PayloadFactory
	 */
	protected PayloadFactory $payloadFactory;

	/**
	 * @var ExecutorFactory
	 */
	protected ExecutorFactory $executorFactory;

	/**
	 * constructor
	 *
	 * @param string $textDomain
	 * @param string $adapterName
	 * @param string $name
	 * @param ClientInterface $client
	 * @param LoggerInterface $logger
	 * @param KeyGeneratorInterface $keyGenerator
	 * @param CacheInterface $cache
	 */
	public function __construct(
		string $textDomain,
		string $adapterName,
		string $name,
		ClientInterface $client,
		LoggerInterface $logger,
		KeyGeneratorInterface $keyGenerator,
		CacheInterface $cache
	) {
		$this->textDomain = $textDomain;
		$this->adapterName = $adapterName;
		$this->name = $name;
		$this->client = $client;
		$this->logger = $logger;
		$this->keyGenerator = $keyGenerator;
		$this->cache = $cache;

		$this->initClassNameFinder();
		$this->initTypes();
		$this->initFeatures();
		$this->initForm();
		$this->initPayloadFactory();
		$this->initExecutorFactory();

		// json_encode can generate crazy results for floating numbers without adjusting precision
		//@ini_set('precision', '2');
	}

	/**
	 * returns adapter name
	 *
	 * @return string
	 */
	public function getName(): string
	{
		return $this->name;
	}

	/**
	 * returns types
	 *
	 * @return TypesInterface
	 */
	public function getTypes(): TypesInterface
	{
		return $this->types;
	}

	/**
	 * returns features
	 *
	 * @return FeaturesInterface
	 */
	public function getFeatures(): FeaturesInterface
	{
		return $this->features;
	}

	/**
	 * returns form
	 *
	 * @return FormInterface
	 */
	public function getForm(): FormInterface
	{
		return $this->form;
	}

	/**
	 * initializes adapter with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function init(array $data): PromiseInterface
	{
		$promise = new Promise();
		if (false === $this->canUseEndPoint('GetCarriers', $data)) {
			$promise->resolve([]);

			return $promise;
		}

		list($typeValues, $messages) = $this->getTypeValues($data);

		$this->setTypesFrom($typeValues);

		$response = [];
		if (false === empty($messages)) {
			$response['messages'] = $messages;
		}

		$promise->resolve($response);

		return $promise;
	}

	/**
	 * returns true when shipment is domestic
	 *
	 * @param array $data
	 * @return bool
	 */
	public function isDomesticShipment(array $data): bool
	{
		return $this->payloadFactory->create($data)->isDomesticShipment();
	}

	/**
	 * validates given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function validate(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when get shipments end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canGetShipments(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls get shipments end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function getShipments(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when get shipment end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canGetShipment(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls get shipment end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function getShipment(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when get rates end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canGetRates(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls get rates end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function getRates(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when create batch end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canCreateBatch(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls create batch end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function createBatch(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when get batch end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canGetBatch(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls get batch end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function getBatch(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when create manifest end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canCreateManifest(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls create manifest end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function createManifest(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when get manifest end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canGetManifest(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls get manifest end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function getManifest(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when create shipment end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canCreateShipment(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls create shipment end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function createShipment(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when buy shipment end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canBuyShipment(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls buy shipment end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function buyShipment(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when cancel shipment end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canCancelShipment(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls cancel shipment end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function cancelShipment(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when refund shipment end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canRefundShipment(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls refund shipment end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function refundShipment(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when create order end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canCreateOrder(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls create order end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function createOrder(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when get order end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canGetOrder(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls get order end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function getOrder(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when create pickup end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canCreatePickup(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls create pickup end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function createPickup(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when cancel pickup end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canCancelPickup(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls cancel pickup end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function cancelPickup(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when get locations end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canGetLocations(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls get locations end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function getLocations(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when address address end point can be called
	 *
	 * @param array $data
	 * @return bool
	 */
	public function canValidateAddress(array $data): bool
	{
		return $this->canUseEndPoint(substr(__FUNCTION__, 3), $data);
	}

	/**
	 * calls validate address end point with given parameters
	 *
	 * @param array $data
	 * @return PromiseInterface
	 */
	public function validateAddress(array $data): PromiseInterface
	{
		return $this->callEndPoint(__FUNCTION__, $data);
	}

	/**
	 * returns true when can use endpoint method
	 *
	 * @param string $endPointName
	 * @param array $data
	 * @return bool
	 */
	protected function canUseEndPoint(string $endPointName, array $data): bool
	{
		return $this->executorFactory->create($endPointName)->canUse($data);
	}

	/**
	 * calls end point method
	 *
	 * @param string $endPointName
	 * @param array $data
	 * @return PromiseInterface
	 */
	protected function callEndPoint(string $endPointName, array $data): PromiseInterface
	{
		return $this->executorFactory->create($endPointName)->execute($data);
	}

	/**
	 * returns type values
	 *
	 * @param array $data
	 * @return array
	 */
	protected function getTypeValues(array $data): array
	{
		$cacheKey = $this->keyGenerator->getKey(
			array_merge(
				$this->form->getFieldValues($data),
				[
					'init_types_cache_key' => 'types',
					'sandbox' => !empty($data['sandbox']),
				]
			)
		);

		$typeValuesResult = $this->cache->get($cacheKey);
		if (isset($typeValuesResult[0]) && isset($typeValuesResult[1])) {
			return $typeValuesResult;
		}

		$this->logger->debug(__FILE__, __LINE__, 'getTypeValues, data: %s', print_r($data, true));

		$typeValuesLoader = $this->createTypeValuesLoader();
		$typeValues = $typeValuesLoader->load($data);
		$messages = $typeValuesLoader->getMessages();

		$expiresAfter = self::TYPEVALUES_DEFAULT_CACHE_EXPIRES_AFTER;
		if (false === empty($typeValues) && is_array($typeValues) && empty($messages)) {
			$expiresAfter = self::TYPEVALUES_SUCCESS_CACHE_EXPIRES_AFTER;
		}

		// @codingStandardsIgnoreLine
		$this->logger->debug(__FILE__, __LINE__, 'Store typeValues for the future, typeValues: %s, messages: %s', print_r($typeValues, true), print_r($messages, true));

		$typeValuesResult = [$typeValues, $messages];

		// we don't want to kill previously stored data if type values have not been loaded due to errors
		if (!empty($typeValues) || empty($messages)) {
			$this->cache->set($cacheKey, $typeValuesResult, $expiresAfter);
		}

		return $typeValuesResult;
	}

	/**
	 * sets types from a given array of values
	 *
	 * @param array $typeValues
	 * @return void
	 */
	protected function setTypesFrom(array $typeValues): void
	{
		if (false === empty($typeValues['carriers']) && is_array($typeValues['carriers'])) {
			$this->types->setCarriers(new Collection($typeValues['carriers']));
		}
		if (false === empty($typeValues['packageTypes']) && is_array($typeValues['packageTypes'])) {
			$this->types->setPackageTypes(new Collection($typeValues['packageTypes']));
		}
		if (false === empty($typeValues['services']) && is_array($typeValues['services'])) {
			$this->types->setServices(new Collection($typeValues['services']));
		}
		if (false === empty($typeValues['stores']) && is_array($typeValues['stores'])) {
			$this->types->setStores(new Collection($typeValues['stores']));
		}
		if (false === empty($typeValues['warehouses']) && is_array($typeValues['warehouses'])) {
			$this->types->setWarehouses(new Collection($typeValues['warehouses']));
		}
	}

	/**
	 * inits class name finder for a given adapter name
	 *
	 * @return void
	 */
	protected function initClassNameFinder(): void
	{
		if (isset($this->classNameFinder)) {
			return;
		}

		$baseClassPaths = [];
		$baseClassPaths[] = '\\OneTeamSoftware\\ShippingCarrier\\' . $this->adapterName;
		$baseClassPaths[] = '\\OneTeamSoftware\\ShippingCarrier\\AbstractAdapter';

		$this->classNameFinder = new ClassNameFinder($baseClassPaths);
	}

	/**
	 * inits types
	 *
	 * @return void
	 */
	protected function initTypes(): void
	{
		if (isset($this->types)) {
			return;
		}

		$typesClassName = $this->classNameFinder->find('Type\\Types', Types::class);
		$this->types = new $typesClassName($this->textDomain);
	}

	/**
	 * inits features
	 *
	 * @return void
	 */
	protected function initFeatures(): void
	{
		if (isset($this->features)) {
			return;
		}

		$featuresClassName = $this->classNameFinder->find('Type\\Features', Features::class);
		$this->features = new $featuresClassName();
	}

	/**
	 * inits form
	 *
	 * @return void
	 */
	protected function initForm(): void
	{
		if (isset($this->form)) {
			return;
		}

		$formClassName = $this->classNameFinder->find('Form\\Form', Form::class);
		$this->form = new $formClassName($this->textDomain);
	}

	/**
	 * returns type values loader
	 *
	 * @return TypeValuesLoader
	 */
	protected function createTypeValuesLoader(): TypeValuesLoader
	{
		return new TypeValuesLoader($this->logger, $this->executorFactory);
	}

	/**
	 * inits payload factory
	 *
	 * @return void
	 */
	protected function initPayloadFactory(): void
	{
		if (isset($this->payloadFactory)) {
			return;
		}

		$dimensionsFactory = $this->createDimensionsFactory();
		$weightFactory = $this->createWeightFactory();
		$itemFactory = $this->createItemFactory($dimensionsFactory, $weightFactory);

		$this->payloadFactory = new PayloadFactory(
			$this->types,
			$this->createDictionaryFactory(),
			$this->createParcelsFactory($dimensionsFactory, $weightFactory, $itemFactory),
			$this->createAddressFactory(),
			$itemFactory,
			$dimensionsFactory,
			$weightFactory
		);
	}

	/**
	 * returns dictionary factory
	 *
	 * @return DictionaryFactory
	 */
	protected function createDictionaryFactory(): DictionaryFactory
	{
		return new DictionaryFactory();
	}

	/**
	 * returns address factory
	 *
	 * @return AddressFactory
	 */
	protected function createAddressFactory(): AddressFactory
	{
		return new AddressFactory();
	}

	/**
	 * returns dimensions factory
	 *
	 * @return DimensionsFactory
	 */
	protected function createDimensionsFactory(): DimensionsFactory
	{
		return new DimensionsFactory(new DimensionsArrayBuilder(
			$this->types->getDimensionUnits(),
			new DimensionConverter()
		));
	}

	/**
	 * returns weight factory
	 *
	 * @return WeightFactory
	 */
	protected function createWeightFactory(): WeightFactory
	{
		return new WeightFactory(new WeightArrayBuilder(
			$this->types->getWeightUnits(),
			new WeightConverter()
		));
	}

	/**
	 * returns item factory
	 *
	 * @param DimensionsFactory $dimensionsFactory
	 * @param WeightFactory $weightFactory
	 * @return ItemFactory
	 */
	protected function createItemFactory(DimensionsFactory $dimensionsFactory, WeightFactory $weightFactory): ItemFactory
	{
		return new ItemFactory($dimensionsFactory, $weightFactory);
	}

	/**
	 * returns parcels factory
	 *
	 * @param DimensionsFactory $dimensionsFactory
	 * @param WeightFactory $weightFactory
	 * @param ItemFactory $itemFactory
	 * @return ParcelsFactory
	 */
	protected function createParcelsFactory(
		DimensionsFactory $dimensionsFactory,
		WeightFactory $weightFactory,
		ItemFactory $itemFactory
	): ParcelsFactory {
		return new ParcelsFactory($this->createParcelFactory($dimensionsFactory, $weightFactory, $itemFactory));
	}

	/**
	 * returns parcel factory
	 *
	 * @param DimensionsFactory $dimensionsFactory
	 * @param WeightFactory $weightFactory
	 * @param ItemFactory $itemFactory
	 * @return ParcelFactory
	 */
	protected function createParcelFactory(
		DimensionsFactory $dimensionsFactory,
		WeightFactory $weightFactory,
		ItemFactory $itemFactory
	): ParcelFactory {
		return new ParcelFactory(
			$this->types,
			$dimensionsFactory,
			$weightFactory,
			$itemFactory
		);
	}

	/**
	 * inits executor factory
	 *
	 * @return void
	 */
	protected function initExecutorFactory(): void
	{
		if (isset($this->executorFactory)) {
			return;
		}

		$requestFactory = new RequestFactory($this->classNameFinder);
		$messagesHandler = (new MessagesHandlerFactory($this->classNameFinder))->create();
		$responseHandlerFactory = new ResponseHandlerFactory($this->logger, $messagesHandler, $this->classNameFinder);
		$requestExecutor = new RequestExecutor($this->client, $this->logger, $requestFactory, $responseHandlerFactory);
		$endPointFactory = new EndPointFactory(
			$this->textDomain,
			$this->types,
			$this->logger,
			$this->cache,
			$this->keyGenerator,
			$this->classNameFinder
		);

		$this->executorFactory = new ExecutorFactory(
			$this->features,
			$this->types,
			$this->logger,
			$requestExecutor,
			$endPointFactory,
			$this->payloadFactory,
			$this->classNameFinder,
			$this->cache
		);
	}
}
