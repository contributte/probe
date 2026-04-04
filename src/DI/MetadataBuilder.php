<?php declare(strict_types = 1);

namespace Contributte\Probe\DI;

use Contributte\Probe\Support\LocationResolver;
use Nette\DI\ContainerBuilder;
use Nette\DI\Definitions\AccessorDefinition;
use Nette\DI\Definitions\Definition;
use Nette\DI\Definitions\FactoryDefinition;
use Nette\DI\Definitions\ImportedDefinition;
use Nette\DI\Definitions\LocatorDefinition;
use Nette\DI\Definitions\Reference;
use Nette\DI\Definitions\ServiceDefinition;
use Nette\DI\Definitions\Statement;
use Nette\DI\Helpers;
use Nette\Routing\Router;
use ReflectionClass;
use ReflectionException;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionUnionType;

/**
 * @phpstan-type ProbeLocation array{file: string, line: int}|null
 * @phpstan-type ProbeService array{
 * 	id: string,
 * 	definition_type: string,
 * 	type: ?string,
 * 	result_type: ?string,
 * 	autowired: bool,
 * 	autowired_value: mixed,
 * 	aliases: list<string>,
 * 	tags: list<string>,
 * 	tag_map: array<string, mixed>,
 * 	location: ProbeLocation,
 * 	factory: array<string, mixed>|null,
 * 	setup: list<array<string, mixed>>,
 * 	kinds: list<string>
 * }
 * @phpstan-type ProbeMessengerHandler array{
 * 	service: string,
 * 	class: string,
 * 	bus: string,
 * 	method: string,
 * 	message: string,
 * 	priority: int,
 * 	from_transport: ?string,
 * 	alias: ?string,
 * 	location: ProbeLocation
 * }
 * @phpstan-type ProbeMessengerMessage array{
 * 	class: string,
 * 	kind: string,
 * 	bus: string,
 * 	handlers: list<array{
 * 		service: string,
 * 		class: string,
 * 		method: string,
 * 		priority: int,
 * 		from_transport: ?string,
 * 		alias: ?string,
 * 		location: ProbeLocation
 * 	}>
 * }
 * @phpstan-type ProbeMessenger array{
 * 	available: bool,
 * 	buses: list<array{name: string, service: string, location: ProbeLocation}>,
 * 	transports: list<array{name: string, service: string, location: ProbeLocation}>,
 * 	handlers: list<ProbeMessengerHandler>,
 * 	messages: list<ProbeMessengerMessage>
 * }
 * @phpstan-type MetadataPayload array{
 * 	services: array<string, ProbeService>,
 * 	messenger: ProbeMessenger,
 * 	capabilities: array<string, array{available: bool, details: mixed}>,
 * 	robot_loader: array{directories: list<string>, excludes: list<string>},
 * 	tracy: array{directories: list<string>}
 * }
 */
final class MetadataBuilder
{

	private const MESSENGER_BUS_TAG = 'contributte.messenger.bus';

	private const MESSENGER_HANDLER_TAG = 'contributte.messenger.handler';

	private const MESSENGER_TRANSPORT_TAG = 'contributte.messenger.transport';

	/** @param array<string, mixed> $config */
	public function __construct(
		private readonly ContainerBuilder $builder,
		private readonly array $config,
	)
	{
	}

	/** @return MetadataPayload */
	public function build(): array
	{
		$services = $this->buildServices();
		$messenger = $this->buildMessenger($services);

		return [
			'services' => $services,
			'messenger' => $messenger,
			'capabilities' => [
				'params' => ['available' => true, 'details' => null],
				'services' => ['available' => true, 'details' => count($services)],
				'routes' => ['available' => $this->builder->getByType(Router::class, false) !== null, 'details' => null],
				'robot_loader' => ['available' => class_exists('Nette\\Loaders\\RobotLoader'), 'details' => $this->buildRobotLoaderDirectories()],
				'messenger' => ['available' => $messenger['available'], 'details' => count($messenger['messages'])],
				'tracy_exception' => ['available' => true, 'details' => $this->buildTracyDirectories()],
			],
			'robot_loader' => [
				'directories' => $this->buildRobotLoaderDirectories(),
				'excludes' => $this->buildRobotLoaderExcludes(),
			],
			'tracy' => [
				'directories' => $this->buildTracyDirectories(),
			],
		];
	}

	/** @return array<string, ProbeService> */
	private function buildServices(): array
	{
		$aliasesByService = [];

		foreach ($this->builder->getAliases() as $alias => $service) {
			$aliasesByService[(string) $service][] = (string) $alias;
		}

		$services = [];

		foreach ($this->builder->getDefinitions() as $serviceName => $definition) {
			$type = $definition->getType();
			$resultType = $definition instanceof FactoryDefinition ? $definition->getResultType() : null;
			$reflectType = $resultType ?? $type;

			$services[(string) $serviceName] = [
				'id' => (string) $serviceName,
				'definition_type' => $this->detectDefinitionType($definition),
				'type' => $type,
				'result_type' => $resultType,
				'autowired' => $definition->getAutowired() !== false,
				'autowired_value' => $this->normalizeValue($definition->getAutowired()),
				'aliases' => array_map('strval', $aliasesByService[$serviceName] ?? []),
				'tags' => array_map('strval', array_keys($definition->getTags())),
				'tag_map' => $this->normalizeTagMap($definition->getTags()),
				'location' => LocationResolver::forType($reflectType),
				'factory' => $this->describeDefinitionFactory($definition),
				'setup' => $this->describeDefinitionSetup($definition),
				'kinds' => $this->detectKinds($definition, $reflectType),
			];
		}

		ksort($services);

		return $services;
	}

	/**
	 * @param array<string, ProbeService> $services
	 * @return ProbeMessenger
	 */
	private function buildMessenger(array $services): array
	{
		$busServices = [];
		$transportServices = [];
		$handlerEntries = [];

		foreach ($this->builder->getDefinitions() as $serviceName => $definition) {
			$busTag = $definition->getTag(self::MESSENGER_BUS_TAG);

			if ($busTag !== null) {
				$busServices[] = [
					'name' => is_string($busTag) ? $busTag : (string) $serviceName,
					'service' => (string) $serviceName,
					'location' => $services[$serviceName]['location'] ?? null,
				];
			}

			$transportTag = $definition->getTag(self::MESSENGER_TRANSPORT_TAG);

			if ($transportTag !== null) {
				$transportServices[] = [
					'name' => is_string($transportTag) ? $transportTag : (string) $serviceName,
					'service' => (string) $serviceName,
					'location' => $services[$serviceName]['location'] ?? null,
				];
			}
		}

		$busNames = array_map(static fn (array $bus): string => $bus['name'], $busServices);

		foreach ($this->builder->getDefinitions() as $serviceName => $definition) {
			$type = $definition->getType();

			if (!is_string($type)) {
				continue;
			}

			foreach ($this->extractMessengerHandlers($serviceName, $definition, $busNames) as $handler) {
				$handler['location'] = LocationResolver::forMethod($type, $handler['method']);
				$handlerEntries[] = $handler;
			}
		}

		$messages = [];

		foreach ($handlerEntries as $handler) {
			$key = $handler['bus'] . '|' . $handler['message'];

			if (!isset($messages[$key])) {
				$messages[$key] = [
					'class' => $handler['message'],
					'kind' => $this->detectMessageKind($handler['bus']),
					'bus' => $handler['bus'],
					'handlers' => [],
				];
			}

			$messages[$key]['handlers'][] = [
				'service' => $handler['service'],
				'class' => $handler['class'],
				'method' => $handler['method'],
				'priority' => $handler['priority'],
				'from_transport' => $handler['from_transport'],
				'alias' => $handler['alias'],
				'location' => $handler['location'],
			];
		}

		return [
			'available' => $busServices !== [] || $transportServices !== [] || $handlerEntries !== [],
			'buses' => $busServices,
			'transports' => $transportServices,
			'handlers' => $handlerEntries,
			'messages' => array_values($messages),
		];
	}

	/** @return list<string> */
	private function buildRobotLoaderDirectories(): array
	{
		$parameters = $this->builder->parameters;
		$directories = [];
		$config = $this->getSection('robotLoader');

		foreach ($this->getStringList($config, 'directories') as $directory) {
			$expanded = Helpers::expand($directory, $parameters);

			if (is_string($expanded) && $expanded !== '') {
				$directories[] = $expanded;
			}
		}

		foreach (['srcDir', 'appDir', 'rootDir'] as $parameterName) {
			if (!isset($parameters[$parameterName]) || !is_string($parameters[$parameterName])) {
				continue;
			}

			if ($parameterName !== 'rootDir') {
				$directories[] = $parameters[$parameterName];
			}

			if ($parameterName === 'rootDir' && $parameters[$parameterName] !== '') {
				$directories[] = rtrim($parameters[$parameterName], '/\\') . '/src';
			}
		}

		if (isset($parameters['appDir']) && is_string($parameters['appDir'])) {
			$directories[] = dirname($parameters['appDir']) . '/src';
		}

		return array_values(array_unique($directories));
	}

	/** @return list<string> */
	private function buildRobotLoaderExcludes(): array
	{
		$parameters = $this->builder->parameters;
		$excludes = [];
		$config = $this->getSection('robotLoader');

		if (isset($parameters['rootDir']) && is_string($parameters['rootDir'])) {
			$rootDir = rtrim($parameters['rootDir'], '/\\');
			$excludes[] = $rootDir . '/vendor';
			$excludes[] = $rootDir . '/node_modules';
			$excludes[] = $rootDir . '/tests/tmp';
		}

		foreach ($this->getStringList($config, 'excludes') as $exclude) {
			$expanded = Helpers::expand($exclude, $parameters);

			if (is_string($expanded) && $expanded !== '') {
				$excludes[] = $expanded;
			}
		}

		return array_values(array_unique($excludes));
	}

	/** @return list<string> */
	private function buildTracyDirectories(): array
	{
		$parameters = $this->builder->parameters;
		$directories = [];
		$config = $this->getSection('tracy');

		foreach ($this->getStringList($config, 'directories') as $directory) {
			$expanded = Helpers::expand($directory, $parameters);

			if (is_string($expanded) && $expanded !== '') {
				$directories[] = $expanded;
			}
		}

		foreach (['logDir', 'tempDir'] as $parameterName) {
			if (!isset($parameters[$parameterName]) || !is_string($parameters[$parameterName])) {
				continue;
			}

			$directories[] = $parameterName === 'tempDir'
				? rtrim($parameters[$parameterName], '/\\') . '/log'
				: $parameters[$parameterName];
		}

		return array_values(array_unique($directories));
	}

	private function detectDefinitionType(Definition $definition): string
	{
		return match (true) {
			$definition instanceof ServiceDefinition => 'service',
			$definition instanceof FactoryDefinition => 'factory',
			$definition instanceof LocatorDefinition => 'locator',
			$definition instanceof AccessorDefinition => 'accessor',
			$definition instanceof ImportedDefinition => 'imported',
			default => 'definition',
		};
	}

	/** @return array<string, mixed>|null */
	private function describeDefinitionFactory(Definition $definition): ?array
	{
		if ($definition instanceof ServiceDefinition) {
			return $this->describeStatement($definition->getFactory());
		}

		if ($definition instanceof FactoryDefinition) {
			$resultDefinition = $definition->getResultDefinition();

			return [
				'implement' => $definition->getImplement(),
				'result_type' => $definition->getResultType(),
				'result_factory' => $this->describeStatement($resultDefinition->getFactory()),
			];
		}

		if ($definition instanceof AccessorDefinition) {
			return [
				'implement' => $definition->getImplement(),
				'reference' => $definition->getReference()?->getValue(),
			];
		}

		if ($definition instanceof LocatorDefinition) {
			return [
				'implement' => $definition->getImplement(),
				'tagged' => $definition->getTagged(),
				'references' => array_map(static fn (Reference $reference): string => $reference->getValue(), $definition->getReferences()),
			];
		}

		return null;
	}

	/** @return list<array<string, mixed>> */
	private function describeDefinitionSetup(Definition $definition): array
	{
		if (!$definition instanceof ServiceDefinition) {
			return [];
		}

		return array_values(array_map(fn (Statement $statement): array => $this->describeStatement($statement), $definition->getSetup()));
	}

	/** @return array<string, mixed> */
	private function describeStatement(Statement $statement): array
	{
		return [
			'entity' => $this->describeEntity($statement->getEntity()),
			'arguments' => $this->normalizeValue($statement->arguments),
		];
	}

	private function describeEntity(mixed $entity): mixed
	{
		if ($entity instanceof Reference) {
			return ['reference' => $entity->getValue()];
		}

		if ($entity instanceof Definition) {
			return $entity->getName() ?? $entity->getType() ?? $entity::class;
		}

		if (is_string($entity)) {
			return $entity;
		}

		if (is_array($entity) && count($entity) === 2) {
			[$target, $method] = array_values($entity);

			if ($target instanceof Reference) {
				$target = ['reference' => $target->getValue()];
			}

			if ($target instanceof Definition) {
				$target = $target->getName() ?? $target->getType() ?? $target::class;
			}

			return [
				'target' => $this->normalizeValue($target),
				'method' => is_string($method) ? $method : $this->normalizeValue($method),
			];
		}

		return $this->normalizeValue($entity);
	}

	/** @return list<string> */
	private function detectKinds(Definition $definition, ?string $type): array
	{
		$kinds = [];

		if ($definition->getTag(self::MESSENGER_BUS_TAG) !== null) {
			$kinds[] = 'messenger';
			$kinds[] = 'messenger_bus';
		}

		if ($definition->getTag(self::MESSENGER_TRANSPORT_TAG) !== null) {
			$kinds[] = 'messenger';
			$kinds[] = 'messenger_transport';
		}

		if ($definition->getTag(self::MESSENGER_HANDLER_TAG) !== null) {
			$kinds[] = 'messenger';
			$kinds[] = 'messenger_handler';
		}

		if ($type !== null && $this->isRepository($type)) {
			$kinds[] = 'repository';
		}

		return array_values(array_unique($kinds));
	}

	private function isRepository(string $type): bool
	{
		if (str_ends_with($type, 'Repository')) {
			return true;
		}

		foreach ([
			'Doctrine\\Persistence\\ObjectRepository',
			'Doctrine\\ORM\\EntityRepository',
			'Doctrine\\Bundle\\DoctrineBundle\\Repository\\ServiceEntityRepository',
			'Nextras\\ORM\\Repository\\Repository',
		] as $repositoryType) {
			if ((class_exists($repositoryType) || interface_exists($repositoryType)) && is_a($type, $repositoryType, true)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param list<string> $busNames
	 * @return list<array{
	 * 	service: string,
	 * 	class: string,
	 * 	bus: string,
	 * 	method: string,
	 * 	message: string,
	 * 	priority: int,
	 * 	from_transport: ?string,
	 * 	alias: ?string
	 * }>
	 */
	private function extractMessengerHandlers(string $serviceName, Definition $definition, array $busNames): array
	{
		$type = $definition->getType();

		if (!is_string($type)) {
			return [];
		}

		$descriptors = [];
		$handlerTag = $definition->getTag(self::MESSENGER_HANDLER_TAG);

		if ($handlerTag !== null) {
			$tagValues = is_array($handlerTag) && array_is_list($handlerTag)
				? $handlerTag
				: [$handlerTag];

			foreach ($tagValues as $tagValue) {
				$tagValue = is_array($tagValue) ? $tagValue : [];
				$descriptors[] = [
					'buses' => isset($tagValue['bus']) && is_string($tagValue['bus']) ? [$tagValue['bus']] : $busNames,
					'method' => isset($tagValue['method']) && is_string($tagValue['method']) ? $tagValue['method'] : '__invoke',
					'message' => isset($tagValue['handles']) && is_string($tagValue['handles']) ? $tagValue['handles'] : $this->detectHandledMessage($type, isset($tagValue['method']) && is_string($tagValue['method']) ? $tagValue['method'] : '__invoke'),
					'priority' => isset($tagValue['priority']) && is_numeric($tagValue['priority']) ? (int) $tagValue['priority'] : 0,
					'from_transport' => isset($tagValue['from_transport']) && is_string($tagValue['from_transport']) ? $tagValue['from_transport'] : null,
					'alias' => isset($tagValue['alias']) && is_string($tagValue['alias']) ? $tagValue['alias'] : null,
				];
			}
		}

		foreach ($this->extractAsMessageHandlerAttributes($type) as $attributeDescriptor) {
			$descriptors[] = [
				'buses' => $attributeDescriptor['bus'] === null ? $busNames : [$attributeDescriptor['bus']],
				'method' => $attributeDescriptor['method'],
				'message' => $attributeDescriptor['handles'] ?? $this->detectHandledMessage($type, $attributeDescriptor['method']),
				'priority' => $attributeDescriptor['priority'],
				'from_transport' => $attributeDescriptor['from_transport'],
				'alias' => null,
			];
		}

		$handlers = [];

		foreach ($descriptors as $descriptor) {
			if (!is_string($descriptor['message']) || $descriptor['message'] === '') {
				continue;
			}

			foreach ($descriptor['buses'] !== [] ? $descriptor['buses'] : ['messageBus'] as $busName) {
				$handlers[] = [
					'service' => $serviceName,
					'class' => $type,
					'bus' => $busName,
					'method' => $descriptor['method'],
					'message' => $descriptor['message'],
					'priority' => $descriptor['priority'],
					'from_transport' => $descriptor['from_transport'],
					'alias' => $descriptor['alias'],
				];
			}
		}

		return $handlers;
	}

	/** @return list<array{bus: ?string, method: string, handles: ?string, priority: int, from_transport: ?string}> */
	private function extractAsMessageHandlerAttributes(string $type): array
	{
		$attributeClass = 'Symfony\\Component\\Messenger\\Attribute\\AsMessageHandler';

		if (!class_exists($attributeClass) || !class_exists($type)) {
			return [];
		}

		$reflection = new ReflectionClass($type);
		$descriptors = [];

		foreach ($reflection->getAttributes($attributeClass) as $attribute) {
			/** @var object{bus:?string,method:?string,handles:?string,priority:?int,fromTransport:?string} $instance */
			$instance = $attribute->newInstance();
			$descriptors[] = [
				'bus' => $instance->bus,
				'method' => $instance->method ?? '__invoke',
				'handles' => $instance->handles,
				'priority' => $instance->priority ?? 0,
				'from_transport' => $instance->fromTransport,
			];
		}

		foreach ($reflection->getMethods() as $method) {
			foreach ($method->getAttributes($attributeClass) as $attribute) {
				/** @var object{bus:?string,handles:?string,priority:?int,fromTransport:?string} $instance */
				$instance = $attribute->newInstance();
				$descriptors[] = [
					'bus' => $instance->bus,
					'method' => $method->getName(),
					'handles' => $instance->handles,
					'priority' => $instance->priority ?? 0,
					'from_transport' => $instance->fromTransport,
				];
			}
		}

		return $descriptors;
	}

	private function detectHandledMessage(string $class, string $method): ?string
	{
		if (!class_exists($class)) {
			return null;
		}

		try {
			$reflection = new ReflectionClass($class);
			$reflectionMethod = $reflection->getMethod($method);
		} catch (ReflectionException) {
			return null;
		}

		if ($reflectionMethod->getNumberOfParameters() === 0) {
			return null;
		}

		$type = $reflectionMethod->getParameters()[0]->getType();

		if ($type instanceof ReflectionUnionType || $type instanceof ReflectionIntersectionType || !$type instanceof ReflectionNamedType) {
			return null;
		}

		return $type->getName();
	}

	private function detectMessageKind(string $busName): string
	{
		$normalized = strtolower($busName);

		return match (true) {
			str_contains($normalized, 'command') => 'command',
			str_contains($normalized, 'query') => 'query',
			default => 'message',
		};
	}

	private function normalizeValue(mixed $value): mixed
	{
		if (is_string($value) && str_starts_with($value, '@')) {
			return ['reference' => substr($value, 1)];
		}

		if ($value === null || is_scalar($value)) {
			return $value;
		}

		if ($value instanceof Statement) {
			return $this->describeStatement($value);
		}

		if ($value instanceof Reference) {
			return ['reference' => $value->getValue()];
		}

		if ($value instanceof Definition) {
			return $value->getName() ?? $value->getType() ?? $value::class;
		}

		if (is_array($value)) {
			$result = [];

			foreach ($value as $key => $item) {
				$result[$key] = $this->normalizeValue($item);
			}

			return $result;
		}

		return is_object($value) ? $value::class : get_debug_type($value);
	}

	/**
	 * @param array<string, mixed> $tags
	 * @return array<string, mixed>
	 */
	private function normalizeTagMap(array $tags): array
	{
		$result = [];

		foreach ($tags as $tag => $value) {
			$result[$tag] = $this->normalizeValue($value);
		}

		return $result;
	}

	/** @return array<string, mixed> */
	private function getSection(string $name): array
	{
		$section = $this->config[$name] ?? [];

		return is_array($section) ? $section : [];
	}

	/**
	 * @param array<string, mixed> $config
	 * @return list<string>
	 */
	private function getStringList(array $config, string $key): array
	{
		$values = $config[$key] ?? [];

		if (!is_array($values)) {
			return [];
		}

		return array_values(array_filter($values, 'is_string'));
	}

}
