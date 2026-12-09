<?php

declare(strict_types=1);

use App\Model\Book\BookData;
use App\Model\Book\Import\BookRecordParser;
use App\Model\Book\Import\ImportException;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


$parser = new BookRecordParser();

test('plain list with English keys', function () use ($parser): void {
	$records = $parser->parse('[{"title": " Duna ", "author": "Frank Herbert", "year": 1965, "rating": 5, "genre": "sci-fi"}]');

	Assert::count(1, $records);
	Assert::type(BookData::class, $records[0]);
	Assert::same('Duna', $records[0]->title);
	Assert::same('Frank Herbert', $records[0]->author);
	Assert::same(1965, $records[0]->publishedYear);
	Assert::same(5, $records[0]->rating);
	Assert::same('sci-fi', $records[0]->genre);
	Assert::null($records[0]->annotation);
});

test('wrapper object, Czech keys, year as string and author list', function () use ($parser): void {
	$records = $parser->parse('{"knihy": [
		{"nazev": "Bylo nás pět", "autor": "Karel Poláček", "rok_vydani": "1946", "hodnoceni": "4,6"},
		{"title": "Dobré znamení", "authors": ["Terry Pratchett", {"name": "Neil Gaiman"}], "publishedYear": "1990-05-01"}
	]}');

	Assert::same('Bylo nás pět', $records[0]->title);
	Assert::same(1946, $records[0]->publishedYear);
	Assert::same(5, $records[0]->rating);
	Assert::same('Terry Pratchett, Neil Gaiman', $records[1]->author);
	Assert::same(1990, $records[1]->publishedYear);
});

test('missing values stay empty so that validation can report them', function () use ($parser): void {
	$records = $parser->parse('[{"title": "Bez autora"}, "text"]');

	Assert::same('', $records[0]->author);
	Assert::null($records[0]->publishedYear);
	Assert::type('string', $records[1]);
});

test('ISBN is normalized, zero rating means no rating', function () use ($parser): void {
	$records = $parser->parse('[{"title": "T", "author": "A", "year": 2000, "isbn": "978-0-306-40615-7", "rating": 0}]');

	Assert::same('9780306406157', $records[0]->isbn);
	Assert::null($records[0]->rating);
});

test('UTF-8 BOM is ignored', function () use ($parser): void {
	$records = $parser->parse("\xEF\xBB\xBF" . '[{"title": "T", "author": "A", "year": 2000}]');

	Assert::count(1, $records);
});

test('unreadable files throw a user-facing exception', function () use ($parser): void {
	Assert::exception(fn () => $parser->parse(''), ImportException::class, 'Soubor je prázdný.');
	Assert::exception(fn () => $parser->parse('{nope'), ImportException::class, 'Soubor není platný JSON%a%');
	Assert::exception(fn () => $parser->parse('[]'), ImportException::class, 'Soubor neobsahuje žádné knihy.');
	Assert::exception(fn () => $parser->parse('{"foo": 1}'), ImportException::class, 'V souboru jsme nenašli seznam knih.%a%');
});
