<?php
class Retur extends Model
{
    protected $view = 'returns';
    protected $table = 'returns';   // view sederhana
    protected $pk = 'idretur';
    protected $label = 'Retur';
    protected $entity = 'retur';
    protected $orderDir = 'DESC';

    public function all()
    {
        return $this->rows(
            "SELECT r.idretur, r.created_at, r.idpenerimaan, r.iduser, u.username
               FROM returns r
               LEFT JOIN pengguna u ON u.iduser = r.iduser
              ORDER BY r.idretur DESC"
        );
    }
}
