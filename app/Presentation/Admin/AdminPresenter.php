<?php

declare(strict_types=1);

namespace App\Presentation\Admin;

use App\Presentation\BasePresenter;
use Nette\Security\User;

/** Base for admin pages; requires a signed-in administrator. */
abstract class AdminPresenter extends BasePresenter
{
    public function checkRequirements(mixed $element): void
    {
        parent::checkRequirements($element);

        if ($this->getUser()->isLoggedIn()) {
            return;
        }

        if ($this->getUser()->getLogoutReason() === User::LogoutInactivity) {
            $this->flashMessage('sign.flash.inactive', self::FLASH_INFO);
        }

        $this->redirect(':Admin:Sign:in', ['backlink' => $this->storeRequest()]);
    }
}
