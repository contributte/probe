<?php declare(strict_types = 1);

namespace Tests\Toolkit;

use Contributte\Console\DI\ConsoleExtension;
use Contributte\Probe\DI\ProbeExtension;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nette\DI\ContainerLoader;
use Tests\Fixture\App\CommandBus;
use Tests\Fixture\App\Messenger\SendEmail;
use Tests\Fixture\App\Messenger\SendEmailHandler;
use Tests\Fixture\App\PlainService;
use Tests\Fixture\App\RouterFactory;
use Tests\Fixture\App\SyncTransport;
use Tests\Fixture\App\UserRepository;

final class ContainerFactory
{

	public static function create(): Container
	{
		Tests::prepareDirectories();

		$loader = new ContainerLoader(Tests::TEMP_PATH, true);
		$class = $loader->load(function (Compiler $compiler): void {
			$compiler->addExtension('console', new ConsoleExtension(true));
			$compiler->addExtension('probe', new ProbeExtension());

			$compiler->addConfig([
				'parameters' => [
					'appDir' => Tests::APP_PATH,
					'rootDir' => dirname(Tests::APP_PATH),
					'srcDir' => Tests::APP_PATH,
					'tempDir' => Tests::TEMP_PATH,
					'logDir' => Tests::LOG_PATH,
					'database' => [
						'user' => 'root',
						'password' => 'secret',
					],
					'apiToken' => 'top-secret-token',
				],
			]);

			$builder = $compiler->getContainerBuilder();
			$builder->addDefinition('app.router')
				->setFactory([RouterFactory::class, 'create']);
			$builder->addAlias('router', 'app.router');

			$builder->addDefinition('app.plainService')
				->setFactory(PlainService::class);
			$builder->addAlias('plain', 'app.plainService');

			$builder->addDefinition('app.userRepository')
				->setFactory(UserRepository::class);

			$builder->addDefinition('app.commandBus')
				->setFactory(CommandBus::class)
				->addTag('contributte.messenger.bus', 'commandBus');

			$builder->addDefinition('app.syncTransport')
				->setFactory(SyncTransport::class)
				->addTag('contributte.messenger.transport', 'sync');

			$builder->addDefinition('app.sendEmailHandler')
				->setFactory(SendEmailHandler::class)
				->addTag('contributte.messenger.handler', [
					'bus' => 'commandBus',
					'handles' => SendEmail::class,
					'priority' => 5,
				]);
		}, sha1((string) hrtime(true)));

		/** @var Container $container */
		$container = new $class();
		$container->initialize();

		return $container;
	}

}
