<?php /** @noinspection PhpUnused */

namespace App\FrontModule\Presenters;

use App\FrontModule\Components\ProductCartForm\ProductCartForm;
use App\FrontModule\Components\ProductCartForm\ProductCartFormFactory;
use App\Model\Facades\ProductsFacade;
use Nette\Application\Attributes\Persistent;
use Nette\Application\BadRequestException;
use Nette\Application\UI\Multiplier;

/**
 * Class ProductPresenter
 * @package App\FrontModule\Presenters
 * @property string $category
 */
class ProductPresenter extends BasePresenter{
  private ProductsFacade $productsFacade;
  private ProductCartFormFactory $productCartFormFactory;

  #[Persistent]
  public string $category;

  /**
   * Akce pro zobrazení jednoho produktu
   * @param string $url
   * @throws BadRequestException
   */
  public function renderShow(string $url):void {
    try{
      $product = $this->productsFacade->getProductByUrl($url);
    }catch (\Exception){
      throw new BadRequestException('Produkt nebyl nalezen.');
    }

    $this->template->product = $product;
  }

  /**
   * Akce pro vykreslení přehledu produktů
   */
  public function renderList():void {
    //TODO tady by mělo přibýt filtrování podle kategorie, stránkování atp.
    $this->template->products = $this->productsFacade->findProducts(['order'=>'title']);
  }

  public function createComponentProductCartForm():Multiplier {
    return new Multiplier(function($productId){
      //vytvoříme formulář
      $form = $this->productCartFormFactory->create();
      $form->setDefaults(['productId'=>$productId]);
      $form->onSubmit[] = function(ProductCartForm $form) {
        //najdeme produkt a přidáme ho do košíku
        try{
          $product = $this->productsFacade->getProduct((int)$form->values->productId);
        }catch (\Exception){
          $this->flashMessage('Produkt nenalezen.','error');
          $this->redirect('this');
        }

        //přidání do košíku
        $cart = $this->getComponent('cart');
        $cart->addToCart($product, $form->values->count);
        $form->setValues(['count'=>1]);

        $this->flashMessage('Produkt přidán do košíku');
        if ($this->isAjax()){
          $this->redrawControl('flashes');
          $this->redrawControl('product-'.$product->productId);
          $this->redrawControl('products');
          $this->redrawControl('cart');
        }else{
          $this->redirect('this');
        }
      };

      return $form;
    });
  }








  #region injections
  public function injectProductsFacade(ProductsFacade $productsFacade):void {
    $this->productsFacade=$productsFacade;
  }

  public function injectProductCartFormFactory(ProductCartFormFactory $productCartFormFactory):void {
    $this->productCartFormFactory=$productCartFormFactory;
  }
  #endregion injections
}