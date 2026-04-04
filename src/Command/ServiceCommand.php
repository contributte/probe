<?php declare(strict_types = 1);

namespace Contributte\Probe\Command;

use Contributte\Probe\Inspector\ContainerInspector;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
	name: 'probe:service',
	description: 'List services or inspect a single service definition',
	aliases: ['probe:services', 'probe:container:service', 'probe:container:services'],
)]
final class ServiceCommand extends AbstractProbeCommand
{

	public function __construct(
		private readonly ContainerInspector $inspector,
	)
	{
		parent::__construct();
	}

	protected function configure(): void
	{
		parent::configure();

		$this->addArgument('service', InputArgument::OPTIONAL, 'Service id, alias, or type');
		$this->addOption('kind', null, InputOption::VALUE_REQUIRED, 'Filter services by kind');
		$this->addOption('type', null, InputOption::VALUE_REQUIRED, 'Filter services by type substring');
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$format = $this->getFormat($input);
		$service = $this->getOptionalStringArgument($input, 'service');
		$kind = $this->getOptionalStringOption($input, 'kind');
		$type = $this->getOptionalStringOption($input, 'type');

		if ($service !== null) {
			$entry = $this->inspector->findService($service);
			$payload = $this->createEnvelope([
				'service' => $service,
			], [
				'count' => $entry === null ? 0 : 1,
			], $entry);

			if ($this->isJson($format)) {
				return $this->renderJson($output, $payload);
			}

			$table = new Table($output);
			$table->setHeaders(['Field', 'Value']);

			foreach (($entry ?? ['found' => false]) as $field => $value) {
				$table->addRow([$field, $this->formatValue($value)]);
			}

			$table->render();

			return Command::SUCCESS;
		}

		$services = $this->inspector->listServices(
			$kind,
			$type,
		);

		$payload = $this->createEnvelope([
			'kind' => $kind,
			'type' => $type,
		], ['count' => count($services)], $services);

		if ($this->isJson($format)) {
			return $this->renderJson($output, $payload);
		}

		$table = new Table($output);
		$table->setHeaders(['Service', 'Type', 'Kinds', 'Tags', 'Location']);

		foreach ($services as $entry) {
			$table->addRow([
				$entry['id'],
				$entry['type'] ?? '',
				implode(', ', $entry['kinds']),
				implode(', ', $entry['tags']),
				$entry['location']['file'] ?? '',
			]);
		}

		$table->render();

		return Command::SUCCESS;
	}

}
