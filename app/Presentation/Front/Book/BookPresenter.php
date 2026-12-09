<?php

declare(strict_types=1);

namespace App\Presentation\Front\Book;

use App\Model\Book\Book;
use App\Model\Book\BookQuery;
use App\Model\Book\BookRepository;
use App\Model\Book\BookSort;
use App\Presentation\BasePresenter;
use Nette\Utils\Paginator;

/** Public catalog: list with search and sorting, book detail and printable list. */
final class BookPresenter extends BasePresenter
{
	public const PAGE_SIZE = 20;


	public function __construct(
		private readonly BookRepository $books,
	) {
		parent::__construct();
	}


	public function renderDefault(?string $q = null, ?string $razeni = null, ?string $smer = null, int $strana = 1): void
	{
		$query = BookQuery::fromParameters($q, $razeni, $smer);
		$paginator = new Paginator();
		$paginator->setItemsPerPage(self::PAGE_SIZE);
		$paginator->setItemCount($this->books->count($query));
		$paginator->setPage($strana);

		$this->template->query = $query;
		$this->template->paginator = $paginator;
		$this->template->sortColumns = BookSort::cases();
		$this->template->books = $this->books->search($query, $paginator->getLength(), $paginator->getOffset());
		$this->template->totalCount = $query->isFiltered() ? $this->books->countAll() : $paginator->getItemCount();

		if ($this->isAjax()) {
			$this->redrawControl('results');
		}
	}


	public function renderDetail(int $id): void
	{
		$this->template->book = $this->getBook($id);
	}


	public function renderPrint(?string $q = null, ?string $razeni = null, ?string $smer = null): void
	{
		$query = BookQuery::fromParameters($q, $razeni, $smer);

		$this->template->query = $query;
		$this->template->books = $this->books->search($query);
		$this->template->printedAt = new \DateTimeImmutable();
		$this->template->bodyClass = 'is-print-page';
	}


	private function getBook(int $id): Book
	{
		$book = $this->books->find($id);

		if ($book === null) {
			$this->error('Kniha nebyla nalezena. Možná byla z katalogu odstraněna.');
		}

		return $book;
	}
}
