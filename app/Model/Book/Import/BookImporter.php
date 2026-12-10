<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

use App\Model\Book\BookData;
use App\Model\Book\BookRepository;
use App\Model\Book\BookRules;
use Contributte\Translation\Wrappers\Message;
use Nette\Utils\FileSystem;

/** Two-step import: preview with validation and duplicates, then insert. */
final class BookImporter
{
    public function __construct(
        private readonly string $sampleFile,
        private readonly BookRepository $books,
        private readonly BookRecordParser $parser,
    ) {
    }

    /**
     * @throws ImportException
     */
    public function previewSample(): ImportPreview
    {
        return $this->preview(FileSystem::read($this->sampleFile), basename($this->sampleFile));
    }

    /**
     * @throws ImportException
     */
    public function preview(string $content, string $fileName): ImportPreview
    {
        return new ImportPreview($fileName, $this->classify($this->parser->parse($content)));
    }

    /**
     * Classifies the books once more, so books added since the preview are not inserted twice.
     */
    public function import(ImportPreview $preview): int
    {
        $current = new ImportPreview($preview->fileName, $this->classify($preview->booksToImport()));

        return $this->books->insertMany($current->booksToImport());
    }

    /**
     * @param list<BookData|Message> $records
     * @return list<ImportRow>
     */
    private function classify(array $records): array
    {
        $catalogKeys = $this->books->existingKeys();
        $fileKeys = [];
        $rows = [];

        foreach ($records as $index => $record) {
            $position = $index + 1;

            if ($record instanceof Message) {
                $rows[] = ImportRow::invalid($position, null, [$record]);
                continue;
            }

            $errors = BookRules::validate($record);

            if ($errors !== []) {
                $rows[] = ImportRow::invalid($position, $record, $errors);
                continue;
            }

            $key = $record->duplicateKey();

            if (isset($catalogKeys[$key])) {
                $rows[] = ImportRow::duplicate($position, $record, new Message('import.row.duplicateInCatalog'));
                continue;
            }

            if (isset($fileKeys[$key])) {
                $message = new Message('import.row.duplicateInFile', ['position' => $fileKeys[$key]]);
                $rows[] = ImportRow::duplicate($position, $record, $message);
                continue;
            }

            $fileKeys[$key] = $position;
            $rows[] = ImportRow::new($position, $record);
        }

        return $rows;
    }
}
