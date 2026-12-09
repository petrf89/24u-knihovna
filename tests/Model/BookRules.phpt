<?php

declare(strict_types=1);

use App\Model\Book\BookData;
use App\Model\Book\BookRules;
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
		isbn: '9788000000001',
		rating: 7,
	);

	Assert::same(
		[
			'Chybí název knihy.',
			'Jméno autora je delší než 255 znaků.',
			'Rok vydání musí být mezi 1 a ' . BookRules::yearMax() . '.',
			'ISBN 9788000000001 není platné.',
			'Hodnocení musí být od 1 do 5.',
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
