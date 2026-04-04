<?php declare(strict_types = 1);

namespace Contributte\Probe\Command;

use Contributte\Probe\Inspector\RobotLoaderInspector;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
	name: 'probe:robot-loader',
	description: 'Find classes matching a given type in the codebase',
	aliases: ['probe:class:lookup'],
)]
final class RobotLoaderCommand extends AbstractProbeCommand
{

	public function __construct(
		private readonly RobotLoaderInspector $inspector,
	)
	{
		parent::__construct();
	}

	protected function configure(): void
	{
		parent::configure();

		$this->addOption('type', null, InputOption::VALUE_REQUIRED, 'Class, interface, trait, or enum to search for');
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$type = $this->getOptionalStringOption($input, 'type') ?? '';

		if ($type === '') {
			throw new InvalidArgumentException('Option --type is required.');
		}

		$format = $this->getFormat($input);
		$data = $this->inspector->inspect($type);
		$matches = $data['matches'];
		$payload = $this->createEnvelope(['type' => $type], ['count' => count($matches)], $data);

		if ($this->isJson($format)) {
			return $this->renderJson($output, $payload);
		}

		$table = new Table($output);
		$table->setHeaders(['Class', 'File', 'Line']);

		foreach ($matches as $match) {
			$table->addRow([
				$match['class'],
				$match['location']['file'] ?? '',
				$match['location']['line'] ?? '',
			]);
		}

		$table->render();

		return Command::SUCCESS;
	}

}
