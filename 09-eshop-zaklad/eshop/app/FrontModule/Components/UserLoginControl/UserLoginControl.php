<?php

namespace App\FrontModule\Components\UserLoginControl;

use Nette\Application\AbortException;
use Nette\Application\UI\Control;
use Nette\Application\UI\Template;
use Nette\Security\User;

/**
 * Class UserLoginControl
 * @package App\FrontModule\Components\UserLoginControl
 */
class UserLoginControl extends Control{
  private User $user;

  /**
   * Akce renderující šablonu s odkazem pro zobrazení harmonogramu na desktopu
   * @param array $params = []
   */
  public function render(array $params=[]):void {
    $template=$this->prepareTemplate('default');
    $template->user=$this->user;
    $template->class=(!empty($params['class'])?$params['class']:'');
    $template->render();
  }

  /**
   * Signál pro přihlášení uživatele s uložením requestu
   * @throws AbortException
   */
  public function handleLogin():never {
    if ($this->user->isLoggedIn()){
      $this->getPresenter()->redirect('this');
    }else{
      $this->getPresenter()->redirect(':Front:User:login',['backlink'=>$this->getPresenter()->storeRequest()]);
    }
  }

  /**
   * @throws AbortException
   */
  public function handleLogout():never {
    if (!$this->user->isLoggedIn()){
      $this->getPresenter()->redirect('this');
    }else{
      $this->getPresenter()->redirect(':Front:User:logout');
    }
  }

  /**
   * UserLoginControl constructor.
   * @param User $user
   */
  public function __construct(User $user){
    $this->user=$user;
  }

  /**
   * Metoda vytvářející šablonu komponenty
   * @param string $templateName=''
   * @return Template
   */
  private function prepareTemplate(string $templateName=''):Template {
    $template=$this->getTemplate();
    if (!empty($templateName)){
      $template->setFile(__DIR__.'/templates/'.$templateName.'.latte');
    }
    return $template;
  }

}