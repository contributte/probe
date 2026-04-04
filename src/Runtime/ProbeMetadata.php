<?php declare(strict_types = 1);

namespace Contributte\Probe\Runtime;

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
 * @phpstan-type ProbeCapabilities array<string, array{available: bool, details: mixed}>
 * @phpstan-type ProbeMessenger array{
 * 	available: bool,
 * 	buses: list<array{name: string, service: string, location: ProbeLocation}>,
 * 	transports: list<array{name: string, service: string, location: ProbeLocation}>,
 * 	handlers: list<array{
 * 		service: string,
 * 		class: string,
 * 		bus: string,
 * 		method: string,
 * 		message: string,
 * 		priority: int,
 * 		from_transport: ?string,
 * 		alias: ?string,
 * 		location: ProbeLocation
 * 	}>,
 * 	messages: list<array{
 * 		class: string,
 * 		kind: string,
 * 		bus: string,
 * 		handlers: list<array{
 * 			service: string,
 * 			class: string,
 * 			method: string,
 * 			priority: int,
 * 			from_transport: ?string,
 * 			alias: ?string,
 * 			location: ProbeLocation
 * 		}>
 * 	}>
 * }
 */
final class ProbeMetadata
{

	/**
	 * @param array<string, ProbeService> $services
	 * @param ProbeMessenger $messenger
	 * @param ProbeCapabilities $capabilities
	 * @param list<string> $robotLoaderDirectories
	 * @param list<string> $robotLoaderExcludes
	 * @param list<string> $tracyDirectories
	 */
	public function __construct(
		private readonly array $services,
		private readonly array $messenger,
		private readonly array $capabilities,
		private readonly array $robotLoaderDirectories,
		private readonly array $robotLoaderExcludes,
		private readonly array $tracyDirectories,
	)
	{
	}

	/** @return list<ProbeService> */
	public function listServices(): array
	{
		return array_values($this->services);
	}

	/** @return ProbeService|null */
	public function findService(string $needle): ?array
	{
		if (isset($this->services[$needle])) {
			return $this->services[$needle];
		}

		foreach ($this->services as $service) {
			if ($service['type'] === $needle || in_array($needle, $service['aliases'], true)) {
				return $service;
			}
		}

		return null;
	}

	/** @return ProbeMessenger */
	public function getMessenger(): array
	{
		return $this->messenger;
	}

	/** @return ProbeCapabilities */
	public function getCapabilities(): array
	{
		return $this->capabilities;
	}

	/** @return list<string> */
	public function getRobotLoaderDirectories(): array
	{
		return $this->robotLoaderDirectories;
	}

	/** @return list<string> */
	public function getRobotLoaderExcludes(): array
	{
		return $this->robotLoaderExcludes;
	}

	/** @return list<string> */
	public function getTracyDirectories(): array
	{
		return $this->tracyDirectories;
	}

}
