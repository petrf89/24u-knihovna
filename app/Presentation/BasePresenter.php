<?php

declare(strict_types=1);

namespace App\Presentation;

use Nette\Application\UI\Presenter;
use stdClass;

abstract class BasePresenter extends Presenter
{
	public const FLASH_SUCCESS = 'success';
	public const FLASH_ERROR = 'error';
	public const FLASH_INFO = 'info';


	/**
	 * Flash message with an optional follow-up link rendered next to the text.
	 */
	protected function flashWithLink(string $message, string $type, string $linkLabel, string $linkUrl): stdClass
	{
		$flash = $this->flashMessage($message, $type);
		$flash->linkLabel = $linkLabel;
		$flash->linkUrl = $linkUrl;

		return $flash;
	}
}
