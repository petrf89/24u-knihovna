<?php

declare(strict_types=1);

use App\Model\Book\BookData;
use App\Model\Book\BookRules;
use Contributte\Translation\Wrappers\Message;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('valid book has no errors', function (): void {
    Assert::same([], BookRules::validate(new BookData('Máj', 'Karel Hynek Mácha', 1836, rating: 5)));
});

test('each broken rule produces its own message', function (): void {
    $book = new BookData(
        title: '',
        author: str_repeat('a', BookRules::AUTHOR_MAX_LENGTH + 1),
        publishedYear: BookRules::yearMax() + 1,
        isbn: str_repeat('9', BookRules::ISBN_MAX_LENGTH + 1),
        rating: 7,
    );

    Assert::equal(
        [
            new Message('book.validation.titleMissing'),
            new Message('book.validation.yearRange', ['min' => 1, 'max' => BookRules::yearMax()]),
            new Message('book.validation.authorTooLong', BookRules::AUTHOR_MAX_LENGTH),
            new Message('book.validation.isbnTooLong', BookRules::ISBN_MAX_LENGTH),
            new Message('book.validation.ratingRange', ['min' => 1, 'max' => 5]),
        ],
        BookRules::validate($book),
    );
});

test('duplicate key ignores letter case and surrounding whitespace', function (): void {
    Assert::same(
        (new BookData('Bylo nás pět', 'Karel Poláček', 1946))->duplicateKey(),
        (new BookData('BYLO NÁS PĚT', 'karel poláček', 1946))->duplicateKey(),
    );
    Assert::notSame(
        (new BookData('Máj', 'Mácha', 1836))->duplicateKey(),
        (new BookData('Máj', 'Mácha', 1862))->duplicateKey(),
    );
});
