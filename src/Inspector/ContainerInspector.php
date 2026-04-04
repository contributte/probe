<?php declare(strict_types = 1);

namespace Contributte\Probe\Inspector;

use Contributte\Probe\Runtime\ProbeMetadata;

final class ContainerInspector
{

	public function __construct(
		private readonly ProbeMetadata $metadata,
	)
	{
	}

	/**
	 * @return list<array{
	 * 	id: string,
	 * 	definition_type: string,
	 * 	type: ?string,
	 * 	result_type: ?string,
	 * 	autowired: bool,
	 * 	autowired_value: mixed,
	 * 	aliases: list<string>,
	 * 	tags: list<string>,
	 * 	tag_map: array<string, mixed>,
	 * 	location: array{file: string, line: int}|null,
	 * 	factory: array<string, mixed>|null,
	 * 	setup: list<array<string, mixed>>,
	 * 	kinds: list<string>
	 * }>
	 */
	public function listServices(?string $kind = null, ?string $typeFilter = null): array
	{
		$services = $this->metadata->listServices();

		if ($kind !== null) {
			$services = array_values(array_filter(
				$services,
				static fn (array $service): bool => in_array($kind, $service['kinds'], true),
			));
		}

		if ($typeFilter !== null) {
			$typeNeedle = strtolower($typeFilter);
			$services = array_values(array_filter(
				$services,
				static fn (array $service): bool => is_string($service['type']) && str_contains(strtolower($service['type']), $typeNeedle),
			));
		}

		return $services;
	}

	/**
	 * @return array{
	 * 	id: string,
	 * 	definition_type: string,
	 * 	type: ?string,
	 * 	result_type: ?string,
	 * 	autowired: bool,
	 * 	autowired_value: mixed,
	 * 	aliases: list<string>,
	 * 	tags: list<string>,
	 * 	tag_map: array<string, mixed>,
	 * 	location: array{file: string, line: int}|null,
	 * 	factory: array<string, mixed>|null,
	 * 	setup: list<array<string, mixed>>,
	 * 	kinds: list<string>
	 * }|null
	 */
	public function findService(string $needle): ?array
	{
		return $this->metadata->findService($needle);
	}

}
