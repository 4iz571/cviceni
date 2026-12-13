<?php /** @noinspection PhpUnused */

namespace App\FrontModule\Presenters;

use App\FrontModule\Components\ForgottenPasswordForm\ForgottenPasswordForm;
use App\FrontModule\Components\ForgottenPasswordForm\ForgottenPasswordFormFactory;
use App\FrontModule\Components\NewPasswordForm\NewPasswordForm;
use App\FrontModule\Components\NewPasswordForm\NewPasswordFormFactory;
use App\FrontModule\Components\UserLoginForm\UserLoginForm;
use App\FrontModule\Components\UserLoginForm\UserLoginFormFactory;
use App\FrontModule\Components\UserRegistrationForm\UserRegistrationForm;
use App\FrontModule\Components\UserRegistrationForm\UserRegistrationFormFactory;
use App\Model\Api\Facebook\FacebookApi;
use App\Model\Facades\UsersFacade;
use Facebook\Exceptions\FacebookSDKException;
use Nette;
use Nette\Application\Attributes\Persistent;
use Nette\Application\BadRequestException;

/**
 * Class UserPresenter - presenter pro akce týkající se uživatelů
 * @package App\FrontModule\Presenters
 * @property string $backlink
 */
class UserPresenter extends BasePresenter{

  #[Persistent]
  public string $backlink = '';

  private UsersFacade $usersFacade;
  private UserLoginFormFactory $userLoginFormFactory;
  private UserRegistrationFormFactory $userRegistrationFormFactory;
  private ForgottenPasswordFormFactory $forgottenPasswordFormFactory;
  private NewPasswordFormFactory $newPasswordFormFactory;
  private FacebookApi $facebookApi;
  
  /**
   * Akce pro odhlášení uživatele
   * @throws Nette\Application\AbortException
   */
  public function actionLogout():never {
    if ($this->user->isLoggedIn()){
      $this->user->logout();
    }
    $this->redirect('Homepage:default');
  }

  public function renderLogin():void {
    $this->template->facebookEnabled=$this->facebookApi->isConfigured();
  }

  /**
   * Akce pro přihlášení - pokud už je uživatel přihlášen, tak ho jen přesměrujeme na homepage
   * @throws Nette\Application\AbortException
   */
  public function actionLogin():void {
    if ($this->user->isLoggedIn()){
      //obnovíme uložený požadavek - pokud se to nepovede, pokračujeme přesměrováním
      $this->restoreRequest($this->backlink);
      $this->redirect('Homepage:default');
    }
  }

  /**
   * Akce pro registraci - pokud už je uživatel přihlášen, tak ho jen přesměrujeme na homepage
   * @throws Nette\Application\AbortException
   */
  public function actionRegister():void {
    if ($this->user->isLoggedIn()){
      $this->redirect('Homepage:default');
    }
  }

  /**
   * Akce pro přihlášení pomocí Facebooku
   * @param bool $callback
   * @throws Nette\Application\AbortException
   * @throws Nette\Application\UI\InvalidLinkException
   * @throws \InvalidArgumentException|FacebookSDKException
   */
  public function actionFacebookLogin(bool $callback=false):void {
    //vyhodnotíme, zda jde o návrat z FB, nebo teprve o přesměrování na přihlášení
    if ($callback){
      #region návrat z Facebooku
      try{
        $facebookUser = $this->facebookApi->getFacebookUser();

        //necháme si vytvořit identitu uživatele
        $userIdentity = $this->usersFacade->getFacebookUserIdentity($facebookUser);

        //přihlásíme uživatele
        $this->user->login($userIdentity);

      }catch (\Exception){
        $this->flashMessage('Přihlášení pomocí Facebooku se nezdařilo.','error');
        $this->redirect('Homepage:default');
      }

      //pokračujeme přesměrováním
      $this->redirect('Homepage:default');
      #endregion návrat z Facebooku
    }else{
      #region přesměrování na přihlášení pomocí Facebooku
      $facebookLoginLink = $this->facebookApi->getLoginUrl($this->link('//User:facebookLogin',['callback'=>true, 'backlink'=>'']));
      $this->redirectUrl($facebookLoginLink);
      #endregion přesměrování na přihlášení pomocí Facebooku
    }
  }
  
  /**
   * Akce pro zadání nového hesla v rámci jeho obnovy
   * @param int $user
   * @param string $code
   * @throws BadRequestException
   * @throws Nette\Application\AbortException
   */
  public function renderRenewPassword(int $user, string $code):void {
    if ($this->usersFacade->isValidForgottenPasswordCode($user, $code)){
      #region odkaz na obnovu hesla byl platný
      try{
        $userEntity=$this->usersFacade->getUser($user);
      }catch (\Exception){
        throw new BadRequestException('Požadovaný uživatel neexistuje.','error');
      }

      $form = $this->getComponent('newPasswordForm');
      $form->setDefaults($userEntity);
      #endregion odkaz na obnovu hesla byl platný
    }else{
      #region odkaz již není platný
      $this->flashMessage('Odkaz na změnu hesla již není platný. Pokud potřebujete heslo obnovit, zašlete žádost znovu.','error');
      $this->redirect('Homepage:default');
      #endregion odkaz již není platný
    }
  }

  /**
   * Formulář pro přihlášení existujícího uživatele
   * @return UserLoginForm
   */
  protected function createComponentUserLoginForm():UserLoginForm {
    $form=$this->userLoginFormFactory->create();
    $form->onFinished[]=function()use($form){
      $values=$form->getValues('array');
      try{
        $this->user->login($values['email'],$values['password']);
        //po přihlášení uživatele smažeme jeho kódy na obnovu hesla
        $this->usersFacade->deleteForgottenPasswordsByUser((int)$this->user->id);
      }catch (\Exception){
        $this->flashMessage('Neplatná kombinace e-mailu a hesla!','error');
        $this->redirect('login');
      }

      //obnovíme uložený požadavek - pokud se to nepovede, pokračujeme přesměrováním
      $this->restoreRequest($this->backlink);
      $this->redirect('Homepage:default');
    };
    $form->onCancel[]=function()use($form){
      $this->redirect('Homepage:default');
    };
    return $form;
  }

  /**
   * Formulář pro registraci nového uživatele
   * @return UserRegistrationForm
   */
  protected function createComponentUserRegistrationForm():UserRegistrationForm {
    $form=$this->userRegistrationFormFactory->create();
    $form->onFinished[]=function()use($form){
      $values=$form->getValues('array');
      try{
        //po registraci uživatele rovnou i přihlásíme
        $this->user->login($values['email'],$values['password']);
        $this->flashMessage('Vítejte v našem eshopu :)');
      }catch (\Exception){
        $this->flashMessage('Při registraci se vyskytla chyba','error');
      }
      $this->redirect('Homepage:default');
    };
    $form->onCancel[]=function()use($form){
      $this->redirect('Homepage:default');
    };
    return $form;
  }

  /**
   * Formulář pro obnovu zapomenutého hesla
   * @return ForgottenPasswordForm
   */
  protected function createComponentForgottenPasswordForm():ForgottenPasswordForm {
    $form=$this->forgottenPasswordFormFactory->create();
    $form->onFinished[]=function($message=''){
      if (!empty($message)){
        $this->flashMessage($message);
      }
      $this->redirect('login');
    };
    $form->onCancel[]=function()use($form){
      $this->redirect('login');
    };
    return $form;
  }

  /**
   * Formulář pro zadání nového hesla
   * @return NewPasswordForm
   */
  protected function createComponentNewPasswordForm():NewPasswordForm {
    $form=$this->newPasswordFormFactory->create();
    $form->onFinished[]=function($message=''){
      if (!empty($message)){
        $this->flashMessage($message);
      }
      $this->redirect('login');
    };
    $form->onFailed[]=function($message=''){
      if (!empty($message)){
        $this->flashMessage($message);
      }
      $this->redirect('Homepage:default');
    };
    $form->onCancel[]=function()use($form){
      $this->redirect('Homepage:default');
    };
    return $form;
  }

  #region injections
  public function injectUsersFacade(UsersFacade $usersFacade):void {
    $this->usersFacade=$usersFacade;
  }

  public function injectUserLoginFormFactory(UserLoginFormFactory $userLoginFormFactory):void {
    $this->userLoginFormFactory=$userLoginFormFactory;
  }

  public function injectUserRegistrationFormFactory(UserRegistrationFormFactory $userRegistrationFormFactory):void {
    $this->userRegistrationFormFactory=$userRegistrationFormFactory;
  }

  public function injectForgottenPasswordFormFactory(ForgottenPasswordFormFactory $forgottenPasswordFormFactory):void {
    $this->forgottenPasswordFormFactory=$forgottenPasswordFormFactory;
  }

  public function injectNewPasswordFormFactory(NewPasswordFormFactory $newPasswordFormFactory):void {
    $this->newPasswordFormFactory=$newPasswordFormFactory;
  }

  public function injectFacebookApi( FacebookApi $facebookApi):void {
    $this->facebookApi=$facebookApi;
  }
  #endregion injections
}
