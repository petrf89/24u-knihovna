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
            ->addRoute('admin/sign-in', 'Sign:in')
            ->addRoute('admin/sign-out', 'Sign:out')
            ->addRoute('admin/import', 'Import:default')
            ->addRoute('admin/book/new', 'Book:add')
            ->addRoute('admin/book/<id \d+>', 'Book:edit')
            ->addRoute('admin', 'Book:default');

        $router->withModule('Front')
            ->addRoute('book/<id \d+>', 'Book:detail')
            ->addRoute('print', 'Book:print')
            ->addRoute('', 'Book:default');

        return $router;
    }
}
