<?php declare(strict_types = 1);

namespace Contributte\Probe\Inspector;

use Contributte\Probe\Runtime\ProbeMetadata;
use Contributte\Probe\Support\LocationResolver;
use Nette\Loaders\RobotLoader;

/**
 * @phpstan-type ProbeRobotLoaderMatch array{
 * 	class: string,
 * 	file: string,
 * 	location: array{file: string, line: int}|null
 * }
 */
final class RobotLoaderInspector
{

	public function __construct(
		private readonly ProbeMetadata $metadata,
	)
	{
	}

	/**
	 * @return array{type: string, directories: list<string>, matches: list<ProbeRobotLoaderMatch>}
	 */
	public function inspect(string $type): array
	{
		$directories = array_values(array_filter($this->metadata->getRobotLoaderDirectories(), 'is_dir'));
		$matches = [];

		if ($directories === []) {
			return [
				'type' => $type,
				'directories' => [],
				'matches' => [],
			];
		}

		$loader = new RobotLoader();
		$loader->reportParseErrors(false);
		$loader->addDirectory(...$directories);
		$loader->excludeDirectory(...array_filter($this->metadata->getRobotLoaderExcludes(), 'is_dir'));
		$loader->rebuild();
		$loader->register();

		foreach ($loader->getIndexedClasses() as $class => $file) {
			if (!$this->matchesType($class, $type)) {
				continue;
			}

			$matches[] = [
				'class' => $class,
				'file' => $file,
				'location' => LocationResolver::forType($class),
			];
		}

		usort($matches, static fn (array $left, array $right): int => strcmp($left['class'], $right['class']));

		return [
			'type' => $type,
			'directories' => $directories,
			'matches' => $matches,
		];
	}

	private function matchesType(string $class, string $type): bool
	{
		if ($class === $type) {
			return true;
		}

		if (!class_exists($type) && !interface_exists($type) && !trait_exists($type) && !(function_exists('enum_exists') && enum_exists($type))) {
			return false;
		}

		return is_a($class, $type, true);
	}

}
