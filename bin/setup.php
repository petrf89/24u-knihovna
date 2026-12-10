<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$container = App\Bootstrap::boot()->createContainer();
$setup = $container->getByType(App\Model\Setup\DatabaseSetup::class);
$setup->run(static function (string $message): void {
    echo "[setup] {$message}\n";
});

echo "[setup] Database is ready.\n";
