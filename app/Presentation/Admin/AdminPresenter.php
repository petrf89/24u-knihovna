<?php

declare(strict_types=1);

namespace App\Presentation\Admin;

use App\Presentation\BasePresenter;
use Nette\Security\User;

/** Base for administration pages: everything here requires a signed-in administrator. */
abstract class AdminPresenter extends BasePresenter
{
	public function checkRequirements(mixed $element): void
	{
		parent::checkRequirements($element);

		if ($this->getUser()->isLoggedIn()) {
			return;
		}

		if ($this->getUser()->getLogoutReason() === User::LogoutInactivity) {
			$this->flashMessage('Byli jste odhlášeni kvůli delší nečinnosti. Přihlaste se prosím znovu.', self::FLASH_INFO);
		}

		$this->redirect(':Admin:Sign:in', ['backlink' => $this->storeRequest()]);
	}
}
