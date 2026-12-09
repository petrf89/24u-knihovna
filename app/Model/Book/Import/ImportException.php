<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

/** The import file cannot be read at all; the message is shown to the user. */
final class ImportException extends \RuntimeException
{
}
