<?php

declare(strict_types=1);

use App\Model\Book\BookRepository;
use App\Model\Book\Import\BookImporter;
use App\Model\Book\Import\BookRecordParser;
use App\Model\Book\Import\ImportStatus;
use Dibi\Connection;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


function createImporter(): array
{
	$db = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
	$db->query('CREATE TABLE books (
		id INTEGER PRIMARY KEY AUTOINCREMENT,
		title TEXT NOT NULL,
		author TEXT NOT NULL,
		published_year INTEGER NOT NULL,
		genre TEXT NULL,
		isbn TEXT NULL UNIQUE,
		annotation TEXT NULL,
		rating INTEGER NULL
	)');
	$db->query("INSERT INTO books (title, author, published_year, isbn) VALUES ('Krakatit', 'Karel Čapek', 1924, '9783161484100')");
	$repository = new BookRepository($db);

	return [new BookImporter(__FILE__, $repository, new BookRecordParser()), $repository];
}


test('rows are classified against the catalog and the file itself', function (): void {
	[$importer] = createImporter();
	$preview = $importer->preview(json_encode([
		['title' => 'R.U.R.', 'author' => 'Karel Čapek', 'year' => 1920],
		['title' => 'krakatit', 'author' => 'Karel Čapek', 'year' => 1924],
		['title' => 'Jiný název', 'author' => 'Někdo', 'year' => 2000, 'isbn' => '978-3-16-148410-0'],
		['title' => 'R.U.R.', 'author' => 'karel čapek', 'year' => 1920],
		['title' => '', 'author' => 'Bez názvu', 'year' => 2001],
		'not an object',
	], JSON_THROW_ON_ERROR), 'books.json');

	Assert::same(
		[
			ImportStatus::New,
			ImportStatus::Duplicate,
			ImportStatus::Duplicate,
			ImportStatus::Duplicate,
			ImportStatus::Invalid,
			ImportStatus::Invalid,
		],
		array_map(static fn ($row) => $row->status, $preview->rows),
	);
	Assert::same(['Kniha se stejným názvem, autorem a rokem už v katalogu je.'], $preview->rows[1]->messages);
	Assert::same(['Kniha s ISBN 9783161484100 už v katalogu je.'], $preview->rows[2]->messages);
	Assert::same(['Stejnou knihu obsahuje už záznam č. 1 v tomto souboru.'], $preview->rows[3]->messages);
	Assert::null($preview->rows[5]->book);
	Assert::count(1, $preview->booksToImport());
});

test('invalid row does not reserve its key for a later valid one', function (): void {
	[$importer] = createImporter();
	$preview = $importer->preview(json_encode([
		['title' => 'Máj', 'author' => 'K. H. Mácha', 'year' => 1836, 'isbn' => '123'],
		['title' => 'Máj', 'author' => 'K. H. Mácha', 'year' => 1836],
	], JSON_THROW_ON_ERROR), 'books.json');

	Assert::same(ImportStatus::Invalid, $preview->rows[0]->status);
	Assert::same(ImportStatus::New, $preview->rows[1]->status);
});

test('import skips books added to the catalog after the preview', function (): void {
	[$importer, $repository] = createImporter();
	$preview = $importer->preview(json_encode([
		['title' => 'Bílá nemoc', 'author' => 'Karel Čapek', 'year' => 1937],
		['title' => 'Matka', 'author' => 'Karel Čapek', 'year' => 1938],
	], JSON_THROW_ON_ERROR), 'books.json');

	$repository->insert($preview->rows[0]->book);

	Assert::same(1, $importer->import($preview));
	Assert::same(3, $repository->countAll());
});
