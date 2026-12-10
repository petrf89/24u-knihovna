<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

use Contributte\Translation\Wrappers\Message;
use RuntimeException;

/** The import file is rejected as a whole; the message is shown to the user. */
final class ImportException extends RuntimeException
{
    public function __construct(
        public readonly Message $userMessage,
    ) {
        parent::__construct($userMessage->message);
    }
}
