<?php declare(strict_types = 1);

namespace Contributte\Probe\Command;

use Contributte\Probe\Runtime\ProbeMetadata;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
	name: 'probe:capabilities',
	description: 'List available probe capabilities',
)]
final class CapabilitiesCommand extends AbstractProbeCommand
{

	public function __construct(
		private readonly ProbeMetadata $metadata,
	)
	{
		parent::__construct();
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$format = $this->getFormat($input);
		$data = $this->metadata->getCapabilities();
		$payload = $this->createEnvelope([], ['count' => count($data)], $data);

		if ($this->isJson($format)) {
			return $this->renderJson($output, $payload);
		}

		$table = new Table($output);
		$table->setHeaders(['Capability', 'Available', 'Details']);

		foreach ($data as $name => $capability) {
			$table->addRow([
				$name,
				$capability['available'] ? 'yes' : 'no',
				$this->formatValue($capability['details']),
			]);
		}

		$table->render();

		return Command::SUCCESS;
	}

}
