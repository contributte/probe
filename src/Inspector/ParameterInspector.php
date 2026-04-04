<?php declare(strict_types = 1);

namespace Contributte\Probe\Inspector;

use Contributte\Probe\Support\Redactor;

final class ParameterInspector
{

	public function __construct(
		private readonly Redactor $redactor,
	)
	{
	}

	/**
	 * @param array<string, mixed> $parameters
	 * @return list<array<string, mixed>>
	 */
	public function inspect(array $parameters, bool $includeSensitive, string $filter = ''): array
	{
		$entries = [];
		$needle = strtolower($filter);

		foreach ($parameters as $key => $value) {
			$entries = array_merge($entries, $this->walk($key, $value, $includeSensitive, $needle));
		}

		return $entries;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	private function walk(string $path, mixed $value, bool $includeSensitive, string $needle): array
	{
		if ($needle !== '' && !str_contains(strtolower($path), $needle)) {
			if (!is_array($value)) {
				return [];
			}
		}

		$sensitive = $this->redactor->isSensitivePath($path);
		$entry = [
			'path' => $path,
			'value_type' => $this->describeValueType($value),
			'sensitive' => $sensitive,
		];

		if ($sensitive) {
			if ($includeSensitive) {
				return [$entry];
			}

			return [];
		}

		if (is_array($value)) {
			$entry['summary'] = sprintf('<array:%d>', count($value));
			$entries = [$entry];

			foreach ($value as $key => $item) {
				$entries = array_merge($entries, $this->walk($path . '.' . (string) $key, $item, $includeSensitive, $needle));
			}

			return $entries;
		}

		if (is_object($value)) {
			$entry['summary'] = '<' . $value::class . '>';

			return [$entry];
		}

		$entry['value'] = $value;

		return [$entry];
	}

	private function describeValueType(mixed $value): string
	{
		if ($value === null) {
			return 'null';
		}

		if (is_object($value)) {
			return $value::class;
		}

		return get_debug_type($value);
	}

}
