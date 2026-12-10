<?php

declare(strict_types=1);

use App\Model\Book\BookQuery;
use App\Model\Book\BookSort;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('defaults: sort by title ascending, clean link parameters', function (): void {
    $query = BookQuery::fromParameters(null, null, null);

    Assert::same(BookSort::Title, $query->sort);
    Assert::false($query->descending);
    Assert::same(
        [
            'q' => null,
            'sort' => null,
            'dir' => null,
        ],
        $query->linkParameters(),
    );
});

test('unknown sort column falls back to title, search is trimmed', function (): void {
    $query = BookQuery::fromParameters('  Čapek ', 'nonsense', 'sideways');

    Assert::same('Čapek', $query->search);
    Assert::same(BookSort::Title, $query->sort);
    Assert::true($query->isFiltered());
});

test('rating and year start descending, clicking the active column flips direction', function (): void {
    $query = BookQuery::fromParameters(null, 'rating', null);

    Assert::true($query->descending);
    Assert::same('asc', $query->sortLinkParameters(BookSort::Rating)['dir']);
    Assert::same('desc', $query->sortLinkParameters(BookSort::Year)['dir']);
    Assert::same('asc', $query->sortLinkParameters(BookSort::Author)['dir']);
});
