<?php declare(strict_types = 1);

namespace Contributte\Probe\Support;

use ReflectionClass;
use ReflectionMethod;

final class LocationResolver
{

	/** @return array{file: string, line: int}|null */
	public static function forType(?string $type): ?array
	{
		if (!is_string($type) || $type === '') {
			return null;
		}

		if (!class_exists($type) && !interface_exists($type) && !trait_exists($type) && !(function_exists('enum_exists') && enum_exists($type))) {
			return null;
		}

		$reflection = new ReflectionClass($type);

		$file = $reflection->getFileName();

		if ($file === false) {
			return null;
		}

		$line = $reflection->getStartLine();

		if ($line === false) {
			return null;
		}

		return [
			'file' => $file,
			'line' => $line,
		];
	}

	/** @return array{file: string, line: int}|null */
	public static function forMethod(string $class, string $method): ?array
	{
		if (!class_exists($class)) {
			return null;
		}

		try {
			$reflection = new ReflectionMethod($class, $method);
		} catch (\ReflectionException) {
			return null;
		}

		$file = $reflection->getFileName();

		if ($file === false) {
			return null;
		}

		$line = $reflection->getStartLine();

		if ($line === false) {
			return null;
		}

		return [
			'file' => $file,
			'line' => $line,
		];
	}

}
