<?php declare(strict_types = 1);

namespace Contributte\Probe\Inspector;

use Contributte\Probe\Runtime\ProbeMetadata;
use Contributte\Probe\Support\Redactor;
use DateTimeImmutable;

final class TracyExceptionInspector
{

	private const MAX_TEXT_LENGTH = 4000;

	public function __construct(
		private readonly ProbeMetadata $metadata,
		private readonly Redactor $redactor,
	)
	{
	}

	/** @return array<string, mixed> */
	public function inspect(?string $file, bool $sanitize): array
	{
		$warnings = [];
		$target = $file ?? $this->findLatestFile();

		if ($target === null || !is_file($target)) {
			return [
				'found' => false,
				'warnings' => ['No Tracy exception HTML file was found.'],
			];
		}

		$content = @file_get_contents($target);

		if ($content === false) {
			return [
				'found' => false,
				'warnings' => ['Tracy exception file could not be read.'],
			];
		}

		$title = null;

		if (preg_match('~<title>(.*?)</title>~si', $content, $matches) === 1) {
			$title = trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5));
		}

		$plainText = html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5);
		$collapsedText = preg_replace('~\s+~', ' ', $plainText);
		$text = trim($collapsedText ?? '');
		$truncated = false;

		if ($sanitize) {
			$text = $this->redactor->sanitizeText($text);
		}

		if (strlen($text) > self::MAX_TEXT_LENGTH) {
			$text = substr($text, 0, self::MAX_TEXT_LENGTH);
			$truncated = true;
			$warnings[] = 'The sanitized Tracy text excerpt was truncated.';
		}

		return [
			'found' => true,
			'file' => $target,
			'modified_at' => (new DateTimeImmutable('@' . (string) filemtime($target)))->format(DATE_ATOM),
			'title' => $title,
			'sanitized' => $sanitize,
			'text_excerpt' => $sanitize ? $text : null,
			'truncated' => $truncated,
			'warnings' => $warnings,
		];
	}

	private function findLatestFile(): ?string
	{
		$latestFile = null;
		$latestTime = null;

		foreach ($this->metadata->getTracyDirectories() as $directory) {
			if (!is_dir($directory)) {
				continue;
			}

			$candidates = glob(rtrim($directory, '/\\') . '/*.html');

			if ($candidates === false) {
				$candidates = [];
			}

			foreach ($candidates as $candidate) {
				$mtime = filemtime($candidate);

				if ($mtime === false) {
					continue;
				}

				if ($latestTime === null || $mtime > $latestTime) {
					$latestTime = $mtime;
					$latestFile = $candidate;
				}
			}
		}

		return $latestFile;
	}

}
