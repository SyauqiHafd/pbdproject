<?php
class Pengadaan extends Model
{
    protected $view = 'procurement';
    protected $table = 'procurement';   // view sederhana
    protected $pk = 'idpengadaan';
    protected $label = 'Pengadaan';
    protected $entity = 'pengadaan';
    protected $orderDir = 'DESC';

    /** $status 'P' / 'A' / 'C' untuk menyaring; '%' = semua status. */
    public function all($status = '%')
    {
        return $this->rows(
            "SELECT p.idpengadaan, p.`timestamp` AS tanggal, p.status,
                    p.subtotal AS subtotal_nilai, p.ppn, p.total AS total_nilai,
                    c.nama_corp AS nama_vendor, c.badan AS badan_hukum, u.username
               FROM procurement p
               LEFT JOIN companies c ON c.idvendor = p.idvendor
               LEFT JOIN pengguna u ON u.iduser = p.iduser
              WHERE p.status LIKE ?
              ORDER BY p.idpengadaan DESC",
            's',
            [$status]
        );
    }

    public function header($id)
    {
        $hasil = $this->rows(
            "SELECT subtotal AS subtotal_nilai, ppn, total AS total_nilai FROM procurement WHERE idpengadaan = ?",
            'i',
            [$id]
        );
        return $hasil ? $hasil[0] : null;
    }

    public function detail($id)
    {
        return $this->rows(
            "SELECT b.name AS nama, d.jumlah, d.hargasatu AS harga, d.sub_total AS subtotal
               FROM procurement_detail d
               JOIN products b ON b.idbarang = d.idbarang
              WHERE d.idpengadaan = ?
              ORDER BY d.iddetail_pengadaan",
            'i',
            [$id]
        );
    }

    /** Semua detail, dikelompokkan per idpengadaan (untuk modal detail). */
    public function detailMap()
    {
        $rows = $this->rows(
            "SELECT d.idpengadaan, d.iddetail_pengadaan AS iddetail, b.name AS nama, d.jumlah,
                    d.hargasatu AS harga, d.sub_total AS subtotal
               FROM procurement_detail d
               JOIN products b ON b.idbarang = d.idbarang
              ORDER BY d.iddetail_pengadaan"
        );
        $map = [];
        foreach ($rows as $row) {
            $map[$row['idpengadaan']][] = $row;
        }
        return $map;
    }

    public function vendorOptions()
    {
        return $this->rows(
            "SELECT idvendor, nama_corp, badan FROM companies WHERE status = 'Y' ORDER BY nama_corp"
        );
    }

    public function barangOptions()
    {
        return $this->rows(
            "SELECT idbarang, name AS nama, harga, satuan FROM products WHERE status = 1 ORDER BY name"
        );
    }

    public function buat($userId, $vendorId, $items)
    {
        if (!$items) {
            throw new Exception('Tambahkan minimal satu barang.');
        }

        $this->conn->begin_transaction();
        try {
            $this->call('CALL sp_buat_pengadaan(' . (int) $userId . ', ' . (int) $vendorId . ', @id_pengadaan)');
            $id = (int) $this->conn->query('SELECT @id_pengadaan')->fetch_row()[0];

            foreach ($items as $item) {
                $this->call(
                    'CALL sp_tambah_detail_pengadaan(' . (int) $id . ', ' . (int) $item[0] . ', ' . (int) $item[1] . ')'
                );
            }

            $this->conn->commit();
            return $id;
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}
