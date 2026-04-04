<?php declare(strict_types = 1);

namespace Tests\Toolkit;

final class Tests
{

	public const TEMP_PATH = __DIR__ . '/../tmp';

	public const APP_PATH = __DIR__ . '/../Fixture/App';

	public const LOG_PATH = self::TEMP_PATH . '/log';

	public static function prepareDirectories(): void
	{
		foreach ([self::TEMP_PATH, self::LOG_PATH] as $directory) {
			if (!is_dir($directory)) {
				mkdir($directory, 0777, true);
			}
		}
	}

	public static function writeTracyFixture(): void
	{
		self::prepareDirectories();
		copy(__DIR__ . '/../Fixture/Tracy/exception.html', self::LOG_PATH . '/exception--fixture.html');
	}

}
