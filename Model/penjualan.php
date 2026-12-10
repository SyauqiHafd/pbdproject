<?php
class Penjualan extends Model
{
    protected $view = 'sales';
    protected $table = 'sales';   // view sederhana
    protected $pk = 'idpenjualan';
    protected $label = 'Penjualan';
    protected $entity = 'penjualan';
    protected $orderDir = 'DESC';

    public function all()
    {
        return $this->rows(
            "SELECT p.idpenjualan, p.created_at AS tanggal,
                    p.subtotal AS subtotal_nilai, p.ppn, p.total AS total_nilai,
                    u.username, m.persen
               FROM sales p
               LEFT JOIN pengguna u ON u.iduser = p.iduser
               LEFT JOIN margins m ON m.idmargin_penjualan = p.idmargin_penjualan
              ORDER BY p.idpenjualan DESC"
        );
    }

    public function header($id)
    {
        $hasil = $this->rows(
            "SELECT subtotal AS subtotal_nilai, ppn, total AS total_nilai FROM sales WHERE idpenjualan = ?",
            'i',
            [$id]
        );
        return $hasil ? $hasil[0] : null;
    }

    public function detail($id)
    {
        return $this->rows(
            "SELECT b.name AS nama, d.jumlah, d.hargasatu AS harga, d.subtotal
               FROM sales_detail d
               JOIN products b ON b.idbarang = d.idbarang
              WHERE d.idpenjualan = ?
              ORDER BY d.iddetail_penjualan",
            'i',
            [$id]
        );
    }

    public function detailMap()
    {
        $rows = $this->rows(
            "SELECT d.idpenjualan, b.name AS nama, d.jumlah, d.hargasatu AS harga, d.subtotal
               FROM sales_detail d
               JOIN products b ON b.idbarang = d.idbarang
              ORDER BY d.iddetail_penjualan"
        );
        $map = [];
        foreach ($rows as $row) {
            $map[$row['idpenjualan']][] = $row;
        }
        return $map;
    }

    /** Barang aktif yang stoknya masih ada, lengkap dengan harga jual. */
    public function barangTersedia()
    {
        return $this->rows(
            "SELECT b.idbarang, b.name AS nama, b.satuan,
                    fn_stok_barang(b.idbarang) AS stok,
                    fn_harga_jual(b.idbarang, fn_id_margin_aktif()) AS harga_jual
               FROM products b
              WHERE b.status = 1
             HAVING stok > 0
              ORDER BY b.name"
        );
    }

    public function marginAktif()
    {
        $hasil = $this->rows(
            "SELECT persen FROM margins WHERE idmargin_penjualan = fn_id_margin_aktif()"
        );
        return $hasil ? (float) $hasil[0]['persen'] : null;
    }

    public function countToday()
    {
        return $this->count('DATE(created_at) = CURDATE()');
    }

    /** $items = [[idbarang, jumlah], ...]. */
    public function buat($userId, $items)
    {
        if (!$items) {
            throw new Exception('Tambahkan minimal satu barang.');
        }

        $this->conn->begin_transaction();
        try {
            $this->call('CALL sp_buat_penjualan(' . (int) $userId . ', @id_penjualan)');
            $id = (int) $this->conn->query('SELECT @id_penjualan')->fetch_row()[0];

            foreach ($items as $item) {
                $this->call(
                    'CALL sp_tambah_detail_penjualan(' . (int) $id . ', ' . (int) $item[0] . ', ' . (int) $item[1] . ')'
                );
            }

            $this->conn->commit();
            return $id;
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function nota($id)
    {
        $header = $this->rows(
            "SELECT p.idpenjualan, p.created_at, p.subtotal AS subtotal_nilai, p.ppn,
                    p.total AS total_nilai, m.persen, u.username
               FROM sales p
               LEFT JOIN margins m ON m.idmargin_penjualan = p.idmargin_penjualan
               LEFT JOIN pengguna u ON u.iduser = p.iduser
              WHERE p.idpenjualan = ?",
            'i',
            [$id]
        );
        if (!$header) {
            return null;
        }

        $lines = $this->detail($id);
        $jumlah = 0;
        foreach ($lines as $l) {
            $jumlah += (int) $l['jumlah'];
        }

        return [
            'header'        => $header[0],
            'lines'         => $lines,
            'jumlah_barang' => $jumlah,
        ];
    }
}
