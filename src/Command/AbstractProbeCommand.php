<?php declare(strict_types = 1);

namespace Contributte\Probe\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

abstract class AbstractProbeCommand extends Command
{

	protected const SCHEMA_VERSION = '1.0';

	protected function configure(): void
	{
		$this->addOption('format', null, InputOption::VALUE_REQUIRED, 'Output format (json or table)', 'json');
	}

	/**
	 * @param array<string, mixed> $query
	 * @param array<string, mixed> $meta
	 * @return array<string, mixed>
	 */
	protected function createEnvelope(array $query, array $meta, mixed $data): array
	{
		return [
			'schema_version' => self::SCHEMA_VERSION,
			'command' => $this->getName(),
			'generated_at' => date(DATE_ATOM),
			'query' => $query,
			'meta' => $meta + [
				'count' => is_array($data) ? count($data) : ($data === null ? 0 : 1),
				'sanitized' => false,
				'truncated' => false,
				'warnings' => [],
			],
			'data' => $data,
		];
	}

	protected function isJson(string $format): bool
	{
		return strtolower($format) !== 'table';
	}

	protected function getFormat(InputInterface $input): string
	{
		$format = $input->getOption('format');

		return is_string($format) && $format !== '' ? $format : 'json';
	}

	protected function getOptionalStringOption(InputInterface $input, string $name): ?string
	{
		$value = $input->getOption($name);

		return is_string($value) && $value !== '' ? $value : null;
	}

	protected function getOptionalStringArgument(InputInterface $input, string $name): ?string
	{
		$value = $input->getArgument($name);

		return is_string($value) && $value !== '' ? $value : null;
	}

	protected function formatValue(mixed $value): string
	{
		if ($value === null) {
			return 'null';
		}

		if (is_bool($value)) {
			return $value ? 'true' : 'false';
		}

		if (is_scalar($value)) {
			return (string) $value;
		}

		$json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

		return $json === false ? get_debug_type($value) : $json;
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	protected function renderJson(
		OutputInterface $output,
		array $payload,
	): int
	{
		$output->writeln((string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

		return Command::SUCCESS;
	}

}
