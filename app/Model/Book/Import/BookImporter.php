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
	 * Classifies the records again against the current database, so books added since the preview
	 * was created are skipped instead of being inserted twice.
	 */
	public function import(ImportPreview $preview): int
	{
		return $this->books->insertMany($this->refresh($preview)->booksToImport());
	}


	public function refresh(ImportPreview $preview): ImportPreview
	{
		$records = array_map(
			static fn (ImportRow $row): BookData|string => $row->book ?? implode(' ', $row->messages),
			$preview->rows,
		);
		$rows = array_map(
			static fn (ImportRow $original, ImportRow $current): ImportRow => $original->status === ImportStatus::Invalid ? $original : $current,
			$preview->rows,
			$this->classify($records),
		);

		return new ImportPreview($preview->fileName, $rows);
	}


	/**
	 * @param list<BookData|string> $records
	 * @return list<ImportRow>
	 */
	private function classify(array $records): array
	{
		$existing = $this->books->existingKeys();
		$catalogKeys = $existing['keys'];
		$catalogIsbns = $existing['isbns'];
		$fileKeys = [];
		$fileIsbns = [];
		$rows = [];

		foreach ($records as $index => $record) {
			$position = $index + 1;

			if (is_string($record)) {
				$rows[] = new ImportRow($position, null, ImportStatus::Invalid, [$record]);
				continue;
			}

			$errors = BookRules::validate($record);

			if ($errors !== []) {
				$rows[] = new ImportRow($position, $record, ImportStatus::Invalid, $errors);
				continue;
			}

			$key = $record->duplicateKey();
			$duplicateMessage = match (true) {
				$record->isbn !== null && isset($catalogIsbns[$record->isbn]) => "Kniha s ISBN {$record->isbn} už v katalogu je.",
				isset($catalogKeys[$key]) => 'Kniha se stejným názvem, autorem a rokem už v katalogu je.',
				$record->isbn !== null && isset($fileIsbns[$record->isbn]) => "Stejné ISBN má už záznam č. {$fileIsbns[$record->isbn]} v tomto souboru.",
				isset($fileKeys[$key]) => "Stejnou knihu obsahuje už záznam č. {$fileKeys[$key]} v tomto souboru.",
				default => null,
			};

			if ($duplicateMessage !== null) {
				$rows[] = new ImportRow($position, $record, ImportStatus::Duplicate, [$duplicateMessage]);
				continue;
			}

			$fileKeys[$key] = $position;

			if ($record->isbn !== null) {
				$fileIsbns[$record->isbn] = $position;
			}

			$rows[] = new ImportRow($position, $record, ImportStatus::New);
		}

		return $rows;
	}
}
