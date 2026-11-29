<?php

namespace App\Model\Repositories;

use App\Model\Entities\Cart;

/**
 * Class CartRepository
 * @package App\Model\Repositories
 * @method Cart|null find(int $id)
 * @method Cart|null findBy(array $conditions=null, int $offset=null, int $limit=null)
 * @method Cart[] findAllBy(array $conditions=null, int $offset=null, int $limit=null)
 */
class CartRepository extends BaseRepository{

  /**
   * Metoda pro smazání již neplatných záznamů
   */
  public function deleteOldCarts():void {
    $this->connection->nativeQuery('DELETE FROM `cart` WHERE (user_id IS NULL AND last_modified < (NOW() - INTERVAL 30 DAY)) OR (last_modified < (NOW() - INTERVAL 3 DAY))');
  }

}