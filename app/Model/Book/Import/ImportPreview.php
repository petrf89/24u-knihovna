<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

use App\Model\Book\BookData;

/** Parsed import file waiting for confirmation. */
final readonly class ImportPreview
{
    /**
     * @param list<ImportRow> $rows
     */
    public function __construct(
        public string $fileName,
        public array $rows,
    ) {
    }

    public function count(ImportStatus $status): int
    {
        return count(array_filter($this->rows, static fn (ImportRow $row): bool => $row->status === $status));
    }

    /**
     * @return list<BookData>
     */
    public function booksToImport(): array
    {
        $books = [];

        foreach ($this->rows as $row) {
            if ($row->status === ImportStatus::New && $row->book !== null) {
                $books[] = $row->book;
            }
        }

        return $books;
    }
}
