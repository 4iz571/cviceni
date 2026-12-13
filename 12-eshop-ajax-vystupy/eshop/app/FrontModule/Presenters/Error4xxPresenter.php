<?php

declare(strict_types=1);

namespace App\FrontModule\Presenters;

use Nette;


final class Error4xxPresenter extends Nette\Application\UI\Presenter {
  public function startup(): void {
    parent::startup();
    if (!$this->getRequest()->isMethod(Nette\Application\Request::Forward)) {
      $this->error();
    }
  }

  public function renderDefault(Nette\Application\BadRequestException $exception): void {
    // load template 403.latte or 404.latte or ... 4xx.latte
    $file=__DIR__."/templates/Error/{$exception->getCode()}.latte";
    $this->getTemplate()->setFile(is_file($file) ? $file : __DIR__.'/templates/Error/4xx.latte');
  }
}
