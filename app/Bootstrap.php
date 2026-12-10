<?php

declare(strict_types=1);

namespace App;

use Nette\Bootstrap\Configurator;

/** Configures the application; environment variables override the defaults. */
final class Bootstrap
{
    public const DEFAULT_ADMIN_PASSWORD = 'knihovna';

    public static function boot(): Configurator
    {
        $rootDir = dirname(__DIR__);
        $configurator = new Configurator();
        $configurator->setDebugMode(self::env('APP_DEBUG', '0') === '1');
        $configurator->enableTracy("{$rootDir}/log");
        $configurator->setTempDirectory("{$rootDir}/temp");
        $adminPassword = self::env('ADMIN_PASSWORD', self::DEFAULT_ADMIN_PASSWORD);
        $configurator->addStaticParameters([
            'rootDir' => $rootDir,
            'database' => [
                'host' => self::env('DB_HOST', 'localhost'),
                'name' => self::env('DB_NAME', 'knihovna'),
                'user' => self::env('DB_USER', 'knihovna'),
                'password' => self::env('DB_PASSWORD', ''),
            ],
            'admin' => [
                'username' => self::env('ADMIN_USERNAME', 'admin'),
                'password' => $adminPassword,
                'isDefault' => $adminPassword === self::DEFAULT_ADMIN_PASSWORD,
            ],
            'demoData' => self::env('DEMO_DATA', '1') === '1',
        ]);
        $configurator->addConfig("{$rootDir}/config/common.neon");
        $configurator->addConfig("{$rootDir}/config/services.neon");

        return $configurator;
    }

    private static function env(string $name, string $default): string
    {
        $value = getenv($name);

        return $value === false || $value === '' ? $default : $value;
    }
}
