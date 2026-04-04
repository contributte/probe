<?php declare(strict_types = 1);

namespace Contributte\Probe\Support;

final class Redactor
{

	private const SENSITIVE_PARTS = [
		'password',
		'passwd',
		'pass',
		'pwd',
		'secret',
		'token',
		'apiKey',
		'api_key',
		'privateKey',
		'private_key',
		'authorization',
		'dsn',
	];

	public function isSensitivePath(string $path): bool
	{
		$normalized = strtolower($path);

		foreach (self::SENSITIVE_PARTS as $part) {
			if (str_contains($normalized, strtolower($part))) {
				return true;
			}
		}

		return false;
	}

	public function sanitizeText(string $text): string
	{
		$patterns = [
			'~(Authorization\s*[:=]\s*)([^\s,;]+)~i' => '$1<redacted>',
			'#(Bearer\s+)([-A-Za-z0-9._~+/]+=*)#' => '$1<redacted>',
			'~([a-z][a-z0-9+.-]*://[^:\s]+:)([^@\s]+)(@)~i' => '$1<redacted>$3',
			'~([A-Za-z0-9_]*(?:token|secret|password|passwd|pwd|api[_-]?key)[A-Za-z0-9_]*\s*[:=]\s*)([^\s,;]+)~i' => '$1<redacted>',
		];

		foreach ($patterns as $pattern => $replacement) {
			$text = (string) preg_replace($pattern, $replacement, $text);
		}

		return $text;
	}

}
