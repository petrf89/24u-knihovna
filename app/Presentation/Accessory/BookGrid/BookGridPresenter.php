<?php

declare(strict_types=1);

namespace App\Presentation\Accessory\BookGrid;

use App\Model\Book\BookQuery;
use App\Model\Book\BookRepository;
use App\Presentation\Admin\AdminPresenter;

/** Book list action shared by the catalog and the administration. */
trait BookGridPresenter
{
    private ?BookQuery $gridQuery = null;

    private int $gridPage = 1;

    private BookGridFactory $bookGridFactory;

    private BookRepository $gridBooks;

    public function injectBookGrid(BookGridFactory $bookGridFactory, BookRepository $books): void
    {
        $this->bookGridFactory = $bookGridFactory;
        $this->gridBooks = $books;
    }

    public function actionDefault(?string $q = null, ?string $sort = null, ?string $dir = null, int $page = 1): void
    {
        $this->gridQuery = BookQuery::fromParameters($q, $sort, $dir);
        $this->gridPage = $page;
    }

    public function renderDefault(): void
    {
        $this->template->totalCount = $this->gridBooks->countAll();

        if ($this->isAjax()) {
            $this['bookGrid']->redrawControl('results');
        }
    }

    protected function createComponentBookGrid(): BookGrid
    {
        return $this->bookGridFactory->create(
            $this->gridQuery ?? $this->error(),
            $this->gridPage,
            editable: $this instanceof AdminPresenter,
        );
    }
}
