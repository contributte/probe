<?php declare(strict_types = 1);

namespace Contributte\Probe\Command;

use Contributte\Probe\Runtime\ProbeMetadata;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
	name: 'probe:messenger',
	description: 'Inspect messenger buses, handlers, messages, and transports',
	aliases: ['probe:messenger:overview'],
)]
final class MessengerCommand extends AbstractProbeCommand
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
		$data = $this->metadata->getMessenger();
		$warnings = [];

		if ($data['available'] !== true) {
			$warnings[] = 'Messenger metadata was not detected in the compiled container.';
		}

		$payload = $this->createEnvelope([], [
			'count' => count($data['messages']),
			'warnings' => $warnings,
		], $data);

		if ($this->isJson($format)) {
			return $this->renderJson($output, $payload);
		}

		$output->writeln('<info>Buses</info>');
		$busTable = new Table($output);
		$busTable->setHeaders(['Bus', 'Service']);

		foreach ($data['buses'] as $bus) {
			$busTable->addRow([$bus['name'], $bus['service']]);
		}

		$busTable->render();
		$output->writeln('');

		$output->writeln('<info>Messages</info>');
		$messageTable = new Table($output);
		$messageTable->setHeaders(['Message', 'Kind', 'Bus', 'Handlers']);

		foreach ($data['messages'] as $message) {
			$handlerNames = array_map(
				static fn (array $handler): string => $handler['service'] . ($handler['method'] !== '__invoke' ? '::' . $handler['method'] : ''),
				$message['handlers'],
			);

			$messageTable->addRow([
				$message['class'],
				$message['kind'],
				$message['bus'],
				implode(', ', $handlerNames),
			]);
		}

		$messageTable->render();

		if ($data['transports'] !== []) {
			$output->writeln('');
			$output->writeln('<info>Transports</info>');

			$transportTable = new Table($output);
			$transportTable->setHeaders(['Transport', 'Service']);

			foreach ($data['transports'] as $transport) {
				$transportTable->addRow([$transport['name'], $transport['service']]);
			}

			$transportTable->render();
		}

		return Command::SUCCESS;
	}

}
