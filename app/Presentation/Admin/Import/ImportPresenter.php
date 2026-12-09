<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Import;

use App\Model\Book\Import\BookImporter;
use App\Model\Book\Import\ImportException;
use App\Model\Book\Import\ImportPreview;
use App\Model\Book\Import\ImportPreviewStore;
use App\Model\Book\Import\ImportStatus;
use App\Presentation\Admin\AdminPresenter;
use Dibi\UniqueConstraintViolationException;
use Nette\Application\Attributes\Requires;
use Nette\Application\UI\Form;
use Nette\Http\FileUpload;
use Nette\Http\SessionSection;

final class ImportPresenter extends AdminPresenter
{
	private const SESSION_SECTION = 'bookImport';
	private const SESSION_TOKEN = 'previewToken';
	private const MAX_FILE_SIZE = 5 * 1024 * 1024;


	public function __construct(
		private readonly BookImporter $importer,
		private readonly ImportPreviewStore $previews,
	) {
		parent::__construct();
	}


	public function actionDefault(): void
	{
		$request = $this->getHttpRequest();

		$postDiscarded = $request->isMethod('POST')
			&& (int) $request->getHeader('Content-Length') > 0
			&& $request->getPost() === []
			&& $request->getFiles() === [];

		if ($postDiscarded) {
			$this->flashMessage("Soubor je příliš velký. Nahrajte prosím soubor do {$this->maxFileSizeMb()} MB.", self::FLASH_ERROR);
			$this->redirect('this');
		}
	}


	public function renderDefault(): void
	{
		$preview = $this->getPreview();
		$this->template->preview = $preview;
		$this->template->statuses = ImportStatus::cases();
		$this->template->maxFileSizeMb = $this->maxFileSizeMb();
	}


	#[Requires(methods: 'POST', sameOrigin: true)]
	public function handleUseSample(): void
	{
		$this->createPreview(fn (): ImportPreview => $this->importer->previewSample());
	}


	#[Requires(methods: 'POST', sameOrigin: true)]
	public function handleCancel(): void
	{
		$this->discardPreview();
		$this->redirect('this');
	}


	protected function createComponentUploadForm(): Form
	{
		$form = new Form();
		$form->addUpload('file', 'Soubor JSON')
			->setRequired('Vyberte soubor s knihami.')
			->addRule($form::MaxFileSize, 'Soubor může mít nejvýše %d bajtů.', self::MAX_FILE_SIZE)
			->setHtmlAttribute('accept', '.json,application/json');
		$form->addSubmit('send', 'Načíst a zkontrolovat');

		$form->onSuccess[] = function (Form $form, array $values): void {
			$file = $values['file'];

			if (!$file instanceof FileUpload || !$file->isOk()) {
				$form->addError('Soubor se nepodařilo nahrát. Zkuste to prosím znovu.');

				return;
			}

			$fileName = basename($file->getUntrustedName());

			if (strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== 'json') {
				$form->addError('Nahrajte prosím soubor s příponou .json.');

				return;
			}

			$this->createPreview(
				fn (): ImportPreview => $this->importer->preview($file->getContents() ?? '', $fileName),
				$form,
			);
		};

		return $form;
	}


	protected function createComponentConfirmForm(): Form
	{
		$form = new Form();
		$form->addHidden('token', $this->previewToken());
		$form->addSubmit('import', 'Importovat');

		$form->onSuccess[] = function (Form $form, array $values): void {
			$token = $this->previewToken();

			if ($token === null || $values['token'] !== $token) {
				$this->flashMessage('Mezitím jste načetli jiný soubor (třeba v jiné záložce). Zkontrolujte prosím aktuální náhled.', self::FLASH_INFO);
				$this->redirect('this');
			}

			$preview = $this->previews->load($token);

			if ($preview === null) {
				$this->flashMessage('Náhled importu vypršel. Načtěte soubor prosím znovu.', self::FLASH_INFO);
				$this->redirect('this');
			}

			try {
				$imported = $this->importer->import($preview);
			} catch (UniqueConstraintViolationException) {
				$this->flashMessage('Během importu někdo přidal knihu se stejným ISBN. Zkontrolujte prosím náhled a import spusťte znovu.', self::FLASH_ERROR);
				$this->previews->save($this->importer->refresh($preview), $token);
				$this->redirect('this');
			}

			$skipped = count($preview->rows) - $imported;
			$this->discardPreview();

			$message = "Soubor {$preview->fileName}: importováno {$imported}.";

			if ($skipped > 0) {
				$message .= " Přeskočeno: {$skipped} (duplicity nebo chyby).";
			}

			$this->flashMessage($message, self::FLASH_SUCCESS);
			$this->redirect(':Admin:Book:default');
		};

		return $form;
	}


	/**
	 * @param callable(): ImportPreview $factory
	 */
	private function createPreview(callable $factory, ?Form $form = null): void
	{
		try {
			$preview = $factory();
		} catch (ImportException $e) {
			if ($form !== null) {
				$form->addError($e->getMessage());

				return;
			}

			$this->flashMessage($e->getMessage(), self::FLASH_ERROR);
			$this->redirect('this');
		}

		$this->discardPreview();
		$this->session()->set(self::SESSION_TOKEN, $this->previews->save($preview));
		$this->redirect('this');
	}


	private function getPreview(): ?ImportPreview
	{
		$token = $this->previewToken();

		return $token === null ? null : $this->previews->load($token);
	}


	private function previewToken(): ?string
	{
		$token = $this->session()->get(self::SESSION_TOKEN);

		return is_string($token) ? $token : null;
	}


	private function discardPreview(): void
	{
		$token = $this->previewToken();

		if ($token !== null) {
			$this->previews->delete($token);
		}

		$this->session()->remove();
	}


	private function maxFileSizeMb(): int
	{
		return intdiv(self::MAX_FILE_SIZE, 1024 * 1024);
	}


	private function session(): SessionSection
	{
		return $this->getSession(self::SESSION_SECTION);
	}
}
