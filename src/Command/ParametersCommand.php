<?php declare(strict_types = 1);

namespace Contributte\Probe\Command;

use Contributte\Probe\Inspector\ParameterInspector;
use Contributte\Probe\Runtime\ProbeContext;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
	name: 'probe:params',
	description: 'Dump Nette DI parameters in an AI-friendly format',
	aliases: ['probe:container:parameters'],
)]
final class ParametersCommand extends AbstractProbeCommand
{

	public function __construct(
		private readonly ProbeContext $context,
		private readonly ParameterInspector $inspector,
	)
	{
		parent::__construct();
	}

	protected function configure(): void
	{
		parent::configure();

		$this->addOption('filter', null, InputOption::VALUE_REQUIRED, 'Filter parameter paths by substring');
		$this->addOption('sensitive', null, InputOption::VALUE_NONE, 'Include sensitive keys without exposing real values');
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$format = $this->getFormat($input);
		$filter = $this->getOptionalStringOption($input, 'filter') ?? '';
		$includeSensitive = (bool) $input->getOption('sensitive');

		$parameters = $this->context->getParameters();
		$entries = $this->inspector->inspect($parameters, $includeSensitive, $filter);

		$payload = $this->createEnvelope([
			'filter' => $filter !== '' ? $filter : null,
			'include_sensitive' => $includeSensitive,
		], [
			'count' => count($entries),
			'sanitized' => $includeSensitive,
		], $entries);

		if ($this->isJson($format)) {
			return $this->renderJson($output, $payload);
		}

		$table = new Table($output);
		$table->setHeaders(['Path', 'Type', 'Sensitive', 'Value']);

		foreach ($entries as $entry) {
			$sensitive = ($entry['sensitive'] ?? false) === true;
			$value = $entry['value'] ?? ($entry['summary'] ?? '');

			$table->addRow([
				$entry['path'],
				$entry['value_type'],
				$sensitive ? 'yes' : 'no',
				$sensitive ? '<redacted>' : $this->formatValue($value),
			]);
		}

		$table->render();

		return Command::SUCCESS;
	}

}
