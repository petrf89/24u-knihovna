<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

use App\Model\Book\BookData;

/** One record of the imported file with its validation result. */
final readonly class ImportRow
{
	/**
	 * @param list<string> $messages
	 */
	public function __construct(
		public int $position,
		public ?BookData $book,
		public ImportStatus $status,
		public array $messages = [],
	) {
	}
}
