<?php

declare(strict_types=1);

use App\Presentation\Accessory\LatteExtension;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('Czech plural forms', function (): void {
	Assert::same('0 knih', LatteExtension::plural(0, 'kniha', 'knihy', 'knih'));
	Assert::same('1 kniha', LatteExtension::plural(1, 'kniha', 'knihy', 'knih'));
	Assert::same('3 knihy', LatteExtension::plural(3, 'kniha', 'knihy', 'knih'));
	Assert::same('5 knih', LatteExtension::plural(5, 'kniha', 'knihy', 'knih'));
	Assert::same('22 knih', LatteExtension::plural(22, 'kniha', 'knihy', 'knih'));
});
