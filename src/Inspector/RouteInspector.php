<?php declare(strict_types = 1);

namespace Contributte\Probe\Inspector;

use Nette\Application\Routers\RouteList as ApplicationRouteList;
use Nette\Routing\Route as RoutingRoute;
use Nette\Routing\RouteList as RoutingRouteList;
use Nette\Routing\Router;

final class RouteInspector
{

	/**
	 * @return list<array<string, mixed>>
	 */
	public function inspect(?Router $router): array
	{
		if ($router === null) {
			return [];
		}

		return $this->walk($router, [
			'module' => '',
			'domain' => null,
			'path' => '',
		]);
	}

	/**
	 * @param array{module: string, domain: ?string, path: string} $context
	 * @return list<array<string, mixed>>
	 */
	private function walk(Router $router, array $context): array
	{
		if ($router instanceof RoutingRouteList) {
			$next = $context;
			$next['domain'] = $router->getDomain() ?? $context['domain'];
			$next['path'] .= $router->getPath() ?? '';

			if ($router instanceof ApplicationRouteList && $router->getModule() !== null) {
				$next['module'] .= $router->getModule();
			}

			$rows = [];

			foreach ($router->getRouters() as $subRouter) {
				$rows = array_merge($rows, $this->walk($subRouter, $next));
			}

			return $rows;
		}

		if ($router instanceof RoutingRoute) {
			return [
				[
				'mask' => $router->getMask(),
				'module' => rtrim($context['module'], ':'),
				'domain' => $context['domain'],
				'path' => $context['path'],
				'defaults' => $router->getDefaults(),
				'router_class' => $router::class,
				'supported' => true,
				],
			];
		}

		return [
			[
			'mask' => null,
			'module' => rtrim($context['module'], ':'),
			'domain' => $context['domain'],
			'path' => $context['path'],
			'defaults' => [],
			'router_class' => $router::class,
			'supported' => false,
			],
		];
	}

}
