<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Book;

use App\Model\Book\Book;
use App\Model\Book\BookQuery;
use App\Model\Book\BookRepository;
use App\Model\Book\BookSort;
use App\Presentation\Admin\AdminPresenter;
use App\Presentation\Front\Book\BookPresenter as FrontBookPresenter;
use Nette\Application\Attributes\Requires;
use Nette\Application\UI\Form;
use Nette\Forms\Controls\SubmitButton;
use Nette\Utils\Paginator;

/** Book management: list, add, edit and delete. */
final class BookPresenter extends AdminPresenter
{
	private ?Book $book = null;


	public function __construct(
		private readonly BookRepository $books,
		private readonly BookFormFactory $bookFormFactory,
	) {
		parent::__construct();
	}


	public function renderDefault(?string $q = null, ?string $razeni = null, ?string $smer = null, int $strana = 1): void
	{
		$query = BookQuery::fromParameters($q, $razeni, $smer);
		$paginator = new Paginator();
		$paginator->setItemsPerPage(FrontBookPresenter::PAGE_SIZE);
		$paginator->setItemCount($this->books->count($query));
		$paginator->setPage($strana);

		$this->template->query = $query;
		$this->template->paginator = $paginator;
		$this->template->sortColumns = BookSort::cases();
		$this->template->books = $this->books->search($query, $paginator->getLength(), $paginator->getOffset());

		if ($this->isAjax()) {
			$this->redrawControl('results');
		}
	}


	public function renderAdd(): void
	{
		$this->prepareSuggestions();
	}


	public function actionEdit(int $id): void
	{
		$this->book = $this->books->find($id);

		if ($this->book === null) {
			$this->error('Kniha nebyla nalezena.');
		}
	}


	public function renderEdit(): void
	{
		$this->template->book = $this->book;
		$this->prepareSuggestions();
	}


	#[Requires(methods: 'POST', sameOrigin: true)]
	public function handleDelete(int $id): void
	{
		$book = $this->books->find($id);

		if ($book === null) {
			$this->flashMessage('Kniha už v katalogu není.', self::FLASH_INFO);
			$this->redirect('default');
		}

		$this->books->delete($id);
		$this->flashMessage("Kniha „{$book->title}“ byla smazána.", self::FLASH_SUCCESS);
		$this->redirect('default');
	}


	protected function createComponentBookForm(): Form
	{
		$form = $this->bookFormFactory->create($this->book);
		$form->onSuccess[] = $this->bookFormSucceeded(...);

		return $form;
	}


	private function bookFormSucceeded(Form $form, BookFormData $values): void
	{
		$data = $values->toBookData();

		if ($this->book !== null) {
			$this->books->update($this->book->id, $data);
			$this->flashWithLink(
				"Změny knihy „{$data->title}“ jsou uložené.",
				self::FLASH_SUCCESS,
				'Zobrazit v katalogu',
				$this->link(':Front:Book:detail', $this->book->id),
			);
			$this->redirect('default');
		}

		$id = $this->books->insert($data);
		$this->flashWithLink(
			"Kniha „{$data->title}“ byla přidána do katalogu.",
			self::FLASH_SUCCESS,
			'Zobrazit v katalogu',
			$this->link(':Front:Book:detail', $id),
		);

		/** @var SubmitButton $saveAndNew */
		$saveAndNew = $form['saveAndNew'];
		$this->redirect($saveAndNew->isSubmittedBy() ? 'add' : 'default');
	}


	private function prepareSuggestions(): void
	{
		$this->template->authorSuggestions = $this->bookFormFactory->authorSuggestions();
		$this->template->genreSuggestions = $this->bookFormFactory->genreSuggestions();
	}
}
