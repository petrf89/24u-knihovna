<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

use App\Model\Book\BookData;
use App\Model\Book\BookRepository;
use App\Model\Book\BookRules;
use Nette\Utils\FileSystem;

/** Two-step import: preview (validation + duplicate detection), then insert of the new books. */
final class BookImporter
{
	public function __construct(
		private readonly string $sampleFile,
		private readonly BookRepository $books,
		private readonly BookRecordParser $parser,
	) {
	}


	/**
	 * Preview of the books.json bundled with the application.
	 *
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
		$existing = $this->books->existingKeys();
		$seenKeys = $existing['keys'];
		$seenIsbns = $existing['isbns'];
		$rows = [];

		foreach ($this->parser->parse($content) as $index => $record) {
			$position = $index + 1;

			if (is_string($record)) {
				$rows[] = new ImportRow($position, new BookData('', '', null), ImportStatus::Invalid, [$record]);
				continue;
			}

			$errors = BookRules::validate($record);

			if ($errors !== []) {
				$rows[] = new ImportRow($position, $record, ImportStatus::Invalid, $errors);
				continue;
			}

			$duplicateMessage = match (true) {
				$record->isbn !== null && isset($seenIsbns[$record->isbn]) => "Kniha s ISBN {$record->isbn} už existuje.",
				isset($seenKeys[$record->duplicateKey()]) => 'Kniha se stejným názvem, autorem a rokem už existuje.',
				default => null,
			};

			if ($duplicateMessage !== null) {
				$rows[] = new ImportRow($position, $record, ImportStatus::Duplicate, [$duplicateMessage]);
				continue;
			}

			$seenKeys[$record->duplicateKey()] = true;

			if ($record->isbn !== null) {
				$seenIsbns[$record->isbn] = true;
			}

			$rows[] = new ImportRow($position, $record, ImportStatus::New);
		}

		return new ImportPreview($fileName, $rows);
	}


	public function import(ImportPreview $preview): int
	{
		return $this->books->insertMany($preview->booksToImport());
	}
}
