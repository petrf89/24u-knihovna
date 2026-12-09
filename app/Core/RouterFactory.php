<?php

declare(strict_types=1);

namespace App\Core;

use Nette\Application\Routers\RouteList;

final class RouterFactory
{
	public static function createRouter(): RouteList
	{
		$router = new RouteList();

		$router->withModule('Admin')
			->addRoute('admin/prihlaseni', 'Sign:in')
			->addRoute('admin/odhlaseni', 'Sign:out')
			->addRoute('admin/import', 'Import:default')
			->addRoute('admin/kniha/nova', 'Book:add')
			->addRoute('admin/kniha/<id \d+>', 'Book:edit')
			->addRoute('admin', 'Book:default');

		$router->withModule('Front')
			->addRoute('kniha/<id \d+>', 'Book:detail')
			->addRoute('tisk', 'Book:print')
			->addRoute('', 'Book:default');

		return $router;
	}
}
