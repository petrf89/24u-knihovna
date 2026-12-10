<?php

declare(strict_types=1);

use App\Presentation\Accessory\LatteExtension;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('text is split into paragraphs by blank lines', function (): void {
    Assert::same([], LatteExtension::paragraphs(null));
    Assert::same([], LatteExtension::paragraphs("  \n\n "));
    Assert::same(
        ["První odstavec,\npokračování.", 'Druhý.'],
        LatteExtension::paragraphs("\nPrvní odstavec,\npokračování.\n\n\n  Druhý. \n"),
    );
});
