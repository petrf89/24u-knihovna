<?php

declare(strict_types=1);

namespace App\Presentation\Admin\Sign;

use App\Model\User\LoginThrottle;
use Contributte\Translation\Wrappers\Message;
use Nette\Application\UI\Form;
use Nette\Http\IRequest;
use Nette\Security\AuthenticationException;
use Nette\Security\User;

final class SignInFormFactory
{
    private const SHORT_SESSION = '30 minutes';
    private const REMEMBER_DAYS = 14;

    public function __construct(
        private readonly User $user,
        private readonly LoginThrottle $throttle,
        private readonly IRequest $request,
    ) {
    }

    /**
     * @param callable(): void $onSuccess
     */
    public function create(callable $onSuccess): Form
    {
        $form = new Form();
        $form->addText('username', 'sign.form.username')
            ->setRequired('sign.form.usernameRequired')
            ->setHtmlAttribute('autocomplete', 'username')
            ->setHtmlAttribute('autocapitalize', 'none')
            ->setHtmlAttribute('spellcheck', 'false');
        $form->addPassword('password', 'sign.form.password')
            ->setRequired('sign.form.passwordRequired')
            ->setHtmlAttribute('autocomplete', 'current-password');
        $form->addCheckbox('remember', new Message('sign.form.remember', self::REMEMBER_DAYS));
        $form->addSubmit('send', 'sign.form.submit');

        $form->onSuccess[] = function (Form $form) use ($onSuccess): void {
            $data = $form->getValues(SignInFormData::class);
            $ip = $this->request->getRemoteAddress() ?? '';

            if ($this->throttle->isBlocked($ip)) {
                $form->addError('sign.error.throttled');

                return;
            }

            try {
                $days = self::REMEMBER_DAYS;
                $this->user->setExpiration($data->remember ? "{$days} days" : self::SHORT_SESSION);
                $this->user->login($data->username, $data->password);
            } catch (AuthenticationException $e) {
                $this->throttle->recordFailure($ip);
                $form->addError($e->getMessage());

                return;
            }

            $this->throttle->reset($ip);

            $onSuccess();
        };

        return $form;
    }
}
