<?php declare(strict_types = 1);

namespace Tests\Fixture\App;

use Nette\Application\Routers\Route;
use Nette\Application\Routers\RouteList;
use Nette\Routing\Router;

final class RouterFactory
{

	public static function create(): Router
	{
		$router = new RouteList();
		$router[] = new Route('home', 'Homepage:default');

		$admin = $router->withModule('Admin');
		$admin[] = new Route('admin/<presenter>/<action>', 'Dashboard:default');

		return $router;
	}

}
