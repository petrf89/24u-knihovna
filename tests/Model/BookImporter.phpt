<?php

declare(strict_types=1);

use App\Model\Book\BookData;
use App\Model\Book\BookRepository;
use App\Model\Book\Import\BookImporter;
use App\Model\Book\Import\BookRecordParser;
use App\Model\Book\Import\ImportStatus;
use Contributte\Translation\Wrappers\Message;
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
        isbn TEXT NULL,
        annotation TEXT NULL,
        rating INTEGER NULL CHECK (rating BETWEEN 1 AND 5)
    )');
    $db->query('INSERT INTO books %v', [
        'title' => 'Krakatit',
        'author' => 'Karel Čapek',
        'published_year' => 1924,
    ]);
    $repository = new BookRepository($db);

    return [new BookImporter(__FILE__, $repository, new BookRecordParser()), $repository];
}

test('rows are classified against the catalog and the file itself', function (): void {
    [$importer] = createImporter();
    $preview = $importer->preview(json_encode([
        ['title' => 'R.U.R.', 'author' => 'Karel Čapek', 'year' => 1920],
        ['title' => 'krakatit', 'author' => 'Karel Čapek', 'year' => 1924],
        ['title' => 'R.U.R.', 'author' => 'karel čapek', 'year' => 1920],
        ['title' => '', 'author' => 'Bez názvu', 'year' => 2001],
        'not an object',
        ['title' => 'Máj', 'author' => 'K. H. Mácha', 'year' => 1836, 'isbn' => '80-7335-123-4'],
    ], JSON_THROW_ON_ERROR), 'books.json');

    Assert::same(
        [
            ImportStatus::New,
            ImportStatus::Duplicate,
            ImportStatus::Duplicate,
            ImportStatus::Invalid,
            ImportStatus::Invalid,
            ImportStatus::New,
        ],
        array_map(static fn ($row) => $row->status, $preview->rows),
    );
    Assert::equal([new Message('import.row.duplicateInCatalog')], $preview->rows[1]->messages);
    Assert::equal([new Message('import.row.duplicateInFile', ['position' => 1])], $preview->rows[2]->messages);
    Assert::null($preview->rows[4]->book);
    Assert::count(2, $preview->booksToImport());
});

test('invalid row does not reserve its key for a later valid one', function (): void {
    [$importer] = createImporter();
    $preview = $importer->preview(json_encode([
        ['title' => 'Máj', 'author' => 'K. H. Mácha', 'year' => 3000],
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

test('failed batch insert leaves the catalog unchanged', function (): void {
    [, $repository] = createImporter();

    Assert::exception(
        fn () => $repository->insertMany([
            new BookData('Nová kniha', 'Autor', 2000),
            new BookData('Jiná kniha', 'Autor', 2001, rating: 9),
        ]),
        Dibi\Exception::class,
    );
    Assert::same(1, $repository->countAll());
});

test('the form uses the same duplicate rule as the import', function (): void {
    [, $repository] = createImporter();
    $same = new BookData('KRAKATIT', 'karel čapek', 1924);

    Assert::same(1, $repository->findDuplicateId($same));
    Assert::null($repository->findDuplicateId($same, exceptId: 1));
    Assert::null($repository->findDuplicateId(new BookData('Krakatit', 'Karel Capek', 1924)));
    Assert::null($repository->findDuplicateId(new BookData('Krakatit', 'Karel Čapek', 1925)));
});
