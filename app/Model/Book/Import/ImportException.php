<?php

declare(strict_types=1);

namespace App\Model\Book\Import;

/** The import file is rejected as a whole; the message is shown to the user. */
final class ImportException extends \RuntimeException
{
}
