<?php
class KartuStok extends Model
{
    protected $view = 'stoks';
    protected $table = 'stoks';   // view sederhana (hanya dibaca aplikasi)
    protected $pk = 'idkartu_stok';
    protected $label = 'Kartu Stok';
    protected $entity = 'kartustok';
    protected $orderDir = 'DESC';

    public function all()
    {
        return $this->rows(
            "SELECT k.idkartu_stok, k.jenis_transaksi, k.stokin AS masuk, k.stokout AS keluar,
                    k.stock, k.created_at, k.idtransaksi, k.idbarang, b.name AS nama
               FROM stoks k
               LEFT JOIN products b ON b.idbarang = k.idbarang
              ORDER BY k.idkartu_stok DESC"
        );
    }

    public function stokSaatIni()
    {
        return $this->rows(
            "SELECT b.idbarang, b.name AS nama, b.satuan AS nama_satuan,
                    fn_stok_barang(b.idbarang) AS stok
               FROM products b
              WHERE b.status = 1
              ORDER BY b.name"
        );
    }
}
