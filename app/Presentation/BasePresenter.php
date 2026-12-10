<?php

declare(strict_types=1);

namespace App\Presentation;

use Nette\Application\UI\Form;
use Nette\Application\UI\Presenter;
use Nette\ComponentModel\IComponent;
use Nette\Localization\Translator;
use stdClass;
use Stringable;

abstract class BasePresenter extends Presenter
{
    public const FLASH_SUCCESS = 'success';
    public const FLASH_ERROR = 'error';
    public const FLASH_INFO = 'info';

    protected Translator $translator;

    public function injectTranslator(Translator $translator): void
    {
        $this->translator = $translator;
    }

    public function flashMessage(stdClass|string|Stringable $message, string $type = self::FLASH_INFO): stdClass
    {
        return parent::flashMessage(
            $message instanceof stdClass ? $message : $this->translator->translate($message),
            $type,
        );
    }

    protected function createComponent(string $name): ?IComponent
    {
        $component = parent::createComponent($name);

        if ($component instanceof Form) {
            $component->setTranslator($this->translator);
        }

        return $component;
    }
}
