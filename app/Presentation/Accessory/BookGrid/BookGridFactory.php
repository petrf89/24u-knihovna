<?php

declare(strict_types=1);

namespace App\Presentation\Accessory\BookGrid;

use App\Model\Book\BookQuery;

interface BookGridFactory
{
    public function create(BookQuery $query, int $page, bool $editable): BookGrid;
}
