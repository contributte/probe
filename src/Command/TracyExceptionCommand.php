<?php declare(strict_types = 1);

namespace Contributte\Probe\Command;

use Contributte\Probe\Inspector\TracyExceptionInspector;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
	name: 'probe:tracy:exception',
	description: 'Inspect the latest Tracy exception dump',
)]
final class TracyExceptionCommand extends AbstractProbeCommand
{

	public function __construct(
		private readonly TracyExceptionInspector $inspector,
	)
	{
		parent::__construct();
	}

	protected function configure(): void
	{
		parent::configure();

		$this->addOption('file', null, InputOption::VALUE_REQUIRED, 'Specific Tracy HTML file to inspect');
		$this->addOption('sanitize', null, InputOption::VALUE_NONE, 'Return sanitized plain-text content');
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$format = $this->getFormat($input);
		$file = $this->getOptionalStringOption($input, 'file');
		$sanitize = (bool) $input->getOption('sanitize');

		$data = $this->inspector->inspect($file, $sanitize);
		$found = ($data['found'] ?? false) === true;
		$payload = $this->createEnvelope([
			'file' => $file,
			'sanitize' => $sanitize,
		], [
			'count' => $found ? 1 : 0,
			'sanitized' => $sanitize,
			'truncated' => $data['truncated'] ?? false,
			'warnings' => $data['warnings'] ?? [],
		], $data);

		if ($this->isJson($format)) {
			return $this->renderJson($output, $payload);
		}

		$table = new Table($output);
		$table->setHeaders(['Field', 'Value']);

		foreach ($data as $field => $value) {
			$table->addRow([$field, $this->formatValue($value)]);
		}

		$table->render();

		return Command::SUCCESS;
	}

}
