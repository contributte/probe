<?php declare(strict_types = 1);

namespace Tests\Toolkit;

use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class CommandRunner
{

	/**
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public static function runJson(Application $application, string $commandName, array $input = []): array
	{
		$tester = new CommandTester($application->find($commandName));
		$tester->execute($input + ['command' => $commandName]);

		/** @var array<string, mixed> $decoded */
		$decoded = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);

		return $decoded;
	}

	/**
	 * @param list<array<string, mixed>> $entries
	 */
	public static function containsPath(array $entries, string $path): bool
	{
		foreach ($entries as $entry) {
			if (($entry['path'] ?? null) === $path) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param list<array<string, mixed>> $entries
	 */
	public static function pathHasValue(array $entries, string $path): bool
	{
		foreach ($entries as $entry) {
			if (($entry['path'] ?? null) === $path) {
				return array_key_exists('value', $entry);
			}
		}

		return false;
	}

	/**
	 * @param list<array<string, mixed>> $entries
	 */
	public static function containsService(array $entries, string $serviceId): bool
	{
		foreach ($entries as $entry) {
			if (($entry['id'] ?? null) === $serviceId) {
				return true;
			}
		}

		return false;
	}

}
