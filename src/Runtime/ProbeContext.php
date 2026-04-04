<?php declare(strict_types = 1);

namespace Contributte\Probe\Runtime;

use Nette\DI\Container;

final class ProbeContext
{

	public function __construct(
		private readonly Container $container,
		private readonly ProbeMetadata $metadata,
	)
	{
	}

	/** @return array<string, mixed> */
	public function getParameters(): array
	{
		return $this->container->getParameters();
	}

	public function findByType(string $type): ?object
	{
		if (!class_exists($type) && !interface_exists($type)) {
			return null;
		}

		return $this->container->getByType($type, false);
	}

	public function getMetadata(): ProbeMetadata
	{
		return $this->metadata;
	}

}
