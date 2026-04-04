<?php declare(strict_types = 1);

namespace Contributte\Probe\DI;

use Contributte\Probe\Command\CapabilitiesCommand;
use Contributte\Probe\Command\MessengerCommand;
use Contributte\Probe\Command\ParametersCommand;
use Contributte\Probe\Command\RobotLoaderCommand;
use Contributte\Probe\Command\RoutesCommand;
use Contributte\Probe\Command\ServiceCommand;
use Contributte\Probe\Command\TracyExceptionCommand;
use Contributte\Probe\Inspector\ContainerInspector;
use Contributte\Probe\Inspector\ParameterInspector;
use Contributte\Probe\Inspector\RobotLoaderInspector;
use Contributte\Probe\Inspector\RouteInspector;
use Contributte\Probe\Inspector\TracyExceptionInspector;
use Contributte\Probe\Runtime\ProbeContext;
use Contributte\Probe\Runtime\ProbeMetadata;
use Contributte\Probe\Support\Redactor;
use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\ServiceDefinition;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use stdClass;

/**
 * @method stdClass getConfig()
 */
final class ProbeExtension extends CompilerExtension
{

	public function getConfigSchema(): Schema
	{
		return Expect::structure([
			'robotLoader' => Expect::structure([
				'directories' => Expect::listOf('string')->default([]),
				'excludes' => Expect::listOf('string')->default([]),
			]),
			'tracy' => Expect::structure([
				'directories' => Expect::listOf('string')->default([]),
			]),
		]);
	}

	public function loadConfiguration(): void
	{
		$builder = $this->getContainerBuilder();

		$builder->addDefinition($this->prefix('metadata'))
			->setFactory(ProbeMetadata::class, [[], [], [], [], [], []]);

		$builder->addDefinition($this->prefix('redactor'))
			->setFactory(Redactor::class);

		$builder->addDefinition($this->prefix('context'))
			->setFactory(ProbeContext::class, ['@container', '@' . $this->prefix('metadata')]);

		$builder->addDefinition($this->prefix('inspector.parameters'))
			->setFactory(ParameterInspector::class, ['@' . $this->prefix('redactor')]);

		$builder->addDefinition($this->prefix('inspector.routes'))
			->setFactory(RouteInspector::class);

		$builder->addDefinition($this->prefix('inspector.container'))
			->setFactory(ContainerInspector::class, ['@' . $this->prefix('metadata')]);

		$builder->addDefinition($this->prefix('inspector.robotLoader'))
			->setFactory(RobotLoaderInspector::class, ['@' . $this->prefix('metadata')]);

		$builder->addDefinition($this->prefix('inspector.tracyException'))
			->setFactory(TracyExceptionInspector::class, ['@' . $this->prefix('metadata'), '@' . $this->prefix('redactor')]);

		$this->registerCommand(CapabilitiesCommand::class);
		$this->registerCommand(ParametersCommand::class);
		$this->registerCommand(RoutesCommand::class);
		$this->registerCommand(ServiceCommand::class);
		$this->registerCommand(RobotLoaderCommand::class);
		$this->registerCommand(MessengerCommand::class);
		$this->registerCommand(TracyExceptionCommand::class);
	}

	public function beforeCompile(): void
	{
		$builder = $this->getContainerBuilder();
		$configJson = json_encode($this->getConfig(), JSON_THROW_ON_ERROR);
		$config = json_decode($configJson, true, 512, JSON_THROW_ON_ERROR);
		$metadataBuilder = new MetadataBuilder($builder, is_array($config) ? $config : []);
		$metadata = $metadataBuilder->build();

		/** @var ServiceDefinition $definition */
		$definition = $builder->getDefinition($this->prefix('metadata'));
		$definition->setArguments([
			$metadata['services'],
			$metadata['messenger'],
			$metadata['capabilities'],
			$metadata['robot_loader']['directories'],
			$metadata['robot_loader']['excludes'],
			$metadata['tracy']['directories'],
		]);
	}

	private function registerCommand(string $class): void
	{
		$this->getContainerBuilder()
			->addDefinition($this->prefix('command.' . md5($class)))
			->setFactory($class)
			->setAutowired(false);
	}

}
