<?php

namespace App\FrontModule\Components\CartControl;

use App\Model\Entities\Cart;
use App\Model\Entities\CartItem;
use App\Model\Entities\Product;
use App\Model\Facades\CartFacade;
use Nette\Application\UI\Control;
use Nette\Application\UI\Template;
use Nette\Http\Session;
use Nette\Http\SessionSection;
use Nette\Security\User;

/**
 * Class CartControl
 * @package App\FrontModule\Components\CartControl
 */
class CartControl extends Control{
  private User $user;
  private SessionSection $cartSession;
  private CartFacade $cartFacade;
  private Cart $cart;

  /**
   * Akce renderující šablonu s odkazem pro zobrazení košíku
   * @param array $params = []
   */
  public function render($params=[]):void {
    $template=$this->prepareTemplate('default');
    $template->cart=$this->cart;
    $template->render();
  }

  /**
   * Akce renderující šablonu s výpisem kompletního obsahu košíku
   */
  public function renderList():void {
    $template=$this->prepareTemplate('list');
    $template->cart=$this->cart;
    $template->render();
  }

  /**
   * Metoda pro přidání produktu do košíku
   */
  public function addToCart(Product $product, int $count=1):void {
    $cartItem=null;

    $this->cart->updateCartItems();

    if ($this->cart->items){
      foreach ($this->cart->items as $item){
        if ($item->product->productId==$product->productId){
          $cartItem=$item;
          break;
        }
      }
    }

    if (!$cartItem){
      $cartItem=new CartItem();
      $cartItem->cart=$this->cart;
      $cartItem->product=$product;
    }

    $cartItem->count+=$count;
    if ($cartItem->count>0){
      $this->cartFacade->saveCartItem($cartItem);
    }else{
      $this->cartFacade->deleteCartItem($cartItem);
    }


    $this->cartFacade->saveCart($this->cart);
    $this->cart->updateCartItems();

    $this->redrawControl();
  }

  public function handleRemove($cartItemId):void{
    $this->cart->updateCartItems();
    try{
      $this->cartFacade->deleteCartItem($this->cartFacade->getCartItem($cartItemId));
    }catch (\Exception){
      //chybu odstranění ignorujeme (položka už tam pravděpodobně není)
    }

    if ($this->presenter->isAjax()){
      $this->getPresenter()->redrawControl('content');
      $this->getPresenter()->redrawControl('cart');
      $this->redrawControl();
    }else{
      $this->getPresenter()->redirect('this');
    }
  }

  /**
   * UserLoginControl constructor.
   * @param User $user
   * @param Session $session
   * @param CartFacade $cartFacade
   */
  public function __construct(User $user, Session $session, CartFacade $cartFacade){
    $this->user=$user;
    $this->cartFacade=$cartFacade;
    $this->cartSession=$session->getSection('cart');
    $this->cart=$this->prepareCart();
  }

  /**
   * Metoda pro smazání ID košíku ze session
   * TODO tuto metodu by bylo vhodné zavolat např. při odhlášení uživatele
   * @noinspection PhpUnused
   */
  public function unsetSessionCart():void {
    $this->cartSession->remove('cartId');
  }

  /**
   * Metoda pro smazání již neplatných košíků z databáze
   * TODO tuto metodu je vhodné volat buď cronem, nebo při nějaké pravidelně se opakující události (ale ne při každém načtení stránky); v tomto ukázkovém kódu ji voláme při přípravě nového košíku, ale určitě by šlo najít i vhodnější místo
   */
  public function deleteOldCarts():void {
    $this->cartFacade->deleteOldCarts();
  }

  /**
   * Metoda pro přípravu košíku uloženého v DB
   */
  private function prepareCart():Cart {
    #region zkusíme najít košík podle ID ze session
    try {
      if ($cartId = $this->cartSession->get('cartId')){
        $cart = $this->cartFacade->getCartById((int)$cartId);
        //zkontrolujeme, jestli tu není košík od předchozího uživatele, nebo se nepřihlásil uživatel s prázdným košíkem (případně ho zahodíme)
        if (($cart->userId || empty($cart->items)) && ($cart->userId!=$this->user->id || !$this->user->isLoggedIn())){
          $cart=null;
        }
      }
    }catch (\Exception){
      /*košík se nepovedlo najít*/
      $cart=null;
    }
    #endregion zkusíme najít košík podle ID ze session
    #region vyřešíme vazbu košíku na uživatele, případně vytvoříme košík nový
    if ($this->user->isLoggedIn()){
      if (!empty($cart)){
        //přiřadíme do košíku načteného podle session vazbu na aktuálního uživatele
        if ($cart->userId != $this->user->id){
          $this->cartFacade->deleteCartByUser($this->user->id);
        }
        $cart->userId=$this->user->id;
        $this->cartFacade->saveCart($cart);
      }else{
        //zkusíme najít košík podle ID uživatele - pokud ho nenajdeme, vytvoříme nový
        try{
          $cart=$this->cartFacade->getCartByUser($this->user->getId());
        }catch(\Exception){
          //pokud košík pro daného uživatele neexistuje, založíme nový
          $cart=new Cart();
          $cart->userId=$this->user->id;
          $this->cartFacade->saveCart($cart);
          $this->deleteOldCarts();
        }
      }
    }elseif(empty($cart)){
      //košík jsme zatím nijak nezvládli najít, vytvoříme nový prázdný
      $cart=new Cart();
      $this->cartFacade->saveCart($cart);
    }
    #endregion vyřešíme vazbu košíku na uživatele, případně vytvoříme košík nový

    //aktualizujeme ID košíku v session
    $this->cartSession->set('cartId',$cart->cartId);
    $this->cartFacade->deleteOldCarts();

    return $cart;
  }

  /**
   * Metoda vytvářející šablonu komponenty
   * @param string $templateName=''
   * @return Template
   */
  private function prepareTemplate(string $templateName=''):Template{
    $template=$this->getTemplate();
    if (!empty($templateName)){
      $template->setFile(__DIR__.'/templates/'.$templateName.'.latte');
    }
    return $template;
  }

}
