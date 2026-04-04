<?php declare(strict_types = 1);

namespace Contributte\Probe\Command;

use Contributte\Probe\Inspector\RouteInspector;
use Contributte\Probe\Runtime\ProbeContext;
use Nette\Routing\Router;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
	name: 'probe:routes',
	description: 'Dump application routes',
	aliases: ['probe:router:routes'],
)]
final class RoutesCommand extends AbstractProbeCommand
{

	public function __construct(
		private readonly ProbeContext $context,
		private readonly RouteInspector $inspector,
	)
	{
		parent::__construct();
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$format = $this->getFormat($input);
		$router = $this->context->findByType(Router::class);

		if (!$router instanceof Router) {
			$router = null;
		}

		$routes = $this->inspector->inspect($router);
		$warnings = [];

		if ($router === null) {
			$warnings[] = 'Router service was not found in the container.';
		}

		$payload = $this->createEnvelope([], [
			'count' => count($routes),
			'warnings' => $warnings,
		], $routes);

		if ($this->isJson($format)) {
			return $this->renderJson($output, $payload);
		}

		$table = new Table($output);
		$table->setHeaders(['Mask', 'Module', 'Domain', 'Path', 'Defaults', 'Router']);

		foreach ($routes as $route) {
			$table->addRow([
				$route['mask'] ?? '',
				$route['module'] ?? '',
				$route['domain'] ?? '',
				$route['path'] ?? '',
				$this->formatValue($route['defaults'] ?? []),
				$route['router_class'] ?? '',
			]);
		}

		$table->render();

		return Command::SUCCESS;
	}

}
