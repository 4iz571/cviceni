<?php

namespace App\Model\Repositories;

use App\Model\Entities\ForgottenPassword;

/**
 * Class ForgottenPasswordRepository - repozitář pro "obnovu zapomenutých hesel"
 * @package App\Model\Repositories
 * @method ForgottenPassword|null find(int $id)
 * @method ForgottenPassword|null findBy(array $conditions=null, int $offset=null, int $limit=null)
 * @method ForgottenPassword[] findAllBy(array $conditions=null, int $offset=null, int $limit=null)
 */
class ForgottenPasswordRepository extends BaseRepository{

  /**
   * Metoda pro smazání záznamů pro konkrétního uživatele
   */
  public function deleteForgottenPasswordsByUserId(int $user):void {
    $this->connection->delete($this->getTable())->where(['user_id'=>$user])->execute();
  }

  /**
   * Metoda pro smazání již neplatných záznamů
   */
  public function deleteOldForgottenPasswords():void {
    $this->connection->nativeQuery('DELETE FROM `'.$this->getTable().'` WHERE created < (NOW() - INTERVAL 1 HOUR)');
  }

}