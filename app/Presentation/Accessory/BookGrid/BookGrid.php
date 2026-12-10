<?php

declare(strict_types=1);

namespace App\Presentation\Accessory\BookGrid;

use App\Model\Book\BookQuery;
use App\Model\Book\BookRepository;
use App\Model\Book\BookSort;
use Nette\Application\UI\Control;
use Nette\Bridges\ApplicationLatte\Template;
use Nette\Utils\Paginator;

/** Book list with search, sorting and paging, shared by the catalog and the administration. */
final class BookGrid extends Control
{
    public const PAGE_SIZE = 20;

    public function __construct(
        private readonly BookQuery $query,
        private readonly int $page,
        private readonly bool $editable,
        private readonly BookRepository $books,
    ) {
    }

    public function render(): void
    {
        $paginator = new Paginator();
        $paginator->setItemsPerPage(self::PAGE_SIZE);
        $paginator->setItemCount($this->books->count($this->query));
        $paginator->setPage($this->page);

        $template = $this->getTemplate();
        assert($template instanceof Template);
        $template->render(__DIR__ . '/BookGrid.latte', [
            'query' => $this->query,
            'paginator' => $paginator,
            'sortColumns' => BookSort::cases(),
            'books' => $this->books->search($this->query, $paginator->getLength(), $paginator->getOffset()),
            'editable' => $this->editable,
        ]);
    }
}
