<?php declare(strict_types = 1);

use Contributte\Console\Application;
use Tester\Assert;
use Tests\Fixture\App\Messenger\SendEmail;
use Tests\Fixture\App\UserRepository;
use Tests\Toolkit\CommandRunner;
use Tests\Toolkit\ContainerFactory;
use Tests\Toolkit\Tests;

require __DIR__ . '/../bootstrap.php';

$container = ContainerFactory::create();
/** @var Application $application */
$application = $container->getByType(Application::class);

$params = CommandRunner::runJson($application, 'probe:params');
Assert::same('probe:params', $params['command']);
Assert::true($params['meta']['count'] >= 4);
Assert::false(CommandRunner::containsPath($params['data'], 'database.password'));

$sensitiveParams = CommandRunner::runJson($application, 'probe:params', ['--sensitive' => true]);
Assert::true(CommandRunner::containsPath($sensitiveParams['data'], 'database.password'));
Assert::false(CommandRunner::pathHasValue($sensitiveParams['data'], 'database.password'));

$routes = CommandRunner::runJson($application, 'probe:routes');
Assert::same('probe:routes', $routes['command']);
Assert::count(2, $routes['data']);
Assert::same('home', $routes['data'][0]['mask']);
Assert::same('Admin', $routes['data'][1]['module']);

$services = CommandRunner::runJson($application, 'probe:services');
Assert::true(CommandRunner::containsService($services['data'], 'app.userRepository'));
Assert::true(CommandRunner::containsService($services['data'], 'app.commandBus'));

$serviceDetail = CommandRunner::runJson($application, 'probe:service', ['service' => 'plain']);
Assert::same('app.plainService', $serviceDetail['data']['id']);
Assert::same(['plain'], $serviceDetail['data']['aliases']);

$repositoryServices = CommandRunner::runJson($application, 'probe:service', ['--kind' => 'repository']);
Assert::count(1, $repositoryServices['data']);
Assert::same('app.userRepository', $repositoryServices['data'][0]['id']);

$messenger = CommandRunner::runJson($application, 'probe:messenger');
Assert::true($messenger['data']['available']);
Assert::count(1, $messenger['data']['buses']);
Assert::count(1, $messenger['data']['messages']);
Assert::same(SendEmail::class, $messenger['data']['messages'][0]['class']);

$messengerServices = CommandRunner::runJson($application, 'probe:service', ['--kind' => 'messenger']);
Assert::count(3, $messengerServices['data']);

$robotLoader = CommandRunner::runJson($application, 'probe:robot-loader', ['--type' => UserRepository::class]);
Assert::count(1, $robotLoader['data']['matches']);
Assert::same(UserRepository::class, $robotLoader['data']['matches'][0]['class']);

Tests::writeTracyFixture();
$tracy = CommandRunner::runJson($application, 'probe:tracy:exception', ['--sanitize' => true]);
Assert::true($tracy['data']['found']);
Assert::contains('<redacted>', $tracy['data']['text_excerpt']);
Assert::contains('RuntimeException', (string) $tracy['data']['title']);

$capabilities = CommandRunner::runJson($application, 'probe:capabilities');
Assert::true($capabilities['data']['services']['available']);
Assert::true($capabilities['data']['robot_loader']['available']);
