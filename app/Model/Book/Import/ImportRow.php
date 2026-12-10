<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

use App\Model\Book\BookData;
use Contributte\Translation\Wrappers\Message;

/** One record of the imported file with its validation result. */
final readonly class ImportRow
{
    /**
     * @param list<Message> $messages
     */
    private function __construct(
        public int $position,
        public ?BookData $book,
        public ImportStatus $status,
        public array $messages,
    ) {
    }

    public static function new(int $position, BookData $book): self
    {
        return new self($position, $book, ImportStatus::New, []);
    }

    public static function duplicate(int $position, BookData $book, Message $message): self
    {
        return new self($position, $book, ImportStatus::Duplicate, [$message]);
    }

    /**
     * @param non-empty-list<Message> $errors
     */
    public static function invalid(int $position, ?BookData $book, array $errors): self
    {
        return new self($position, $book, ImportStatus::Invalid, $errors);
    }
}
