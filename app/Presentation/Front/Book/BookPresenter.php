<?php

declare(strict_types=1);

namespace App\Presentation\Front\Book;

use App\Model\Book\BookQuery;
use App\Model\Book\BookRepository;
use App\Presentation\Accessory\BookGrid\BookGridPresenter;
use App\Presentation\BasePresenter;

final class BookPresenter extends BasePresenter
{
    use BookGridPresenter;

    public function __construct(
        private readonly BookRepository $books,
    ) {
        parent::__construct();
    }

    public function renderDetail(int $id): void
    {
        $this->template->book = $this->books->find($id) ?? $this->error('Book not found.');
    }

    public function renderPrint(?string $q = null, ?string $sort = null, ?string $dir = null): void
    {
        $query = BookQuery::fromParameters($q, $sort, $dir);

        $this->template->query = $query;
        $this->template->books = $this->books->search($query);
        $this->template->printedAt = new \DateTimeImmutable();
        $this->template->bodyClass = 'is-print-page';
    }
}
