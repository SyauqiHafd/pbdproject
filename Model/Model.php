<?php
/**
 * Model dasar.
 *
 * Aturan akses data:
 * - SELECT selalu melalui VIEW ($view).
 * - INSERT/UPDATE/DELETE melalui $table. Untuk view sederhana $table = $view;
 *   untuk view kompleks (products, pengguna, margins) $table = tabel asli.
 */
class Model
{
    protected $conn;
    protected $view;       // sumber baca (view)
    protected $table;      // sumber tulis (view sederhana / tabel asli)
    protected $pk = 'id';
    protected $label = '';
    protected $entity = '';
    protected $orderDir = 'ASC';

    public function __construct()
    {
        $this->conn = Database::connect();
    }

    protected function run($sql, $tipe = '', $data = [])
    {
        $stmt = $this->conn->prepare($sql);
        if ($stmt === false) {
            throw new RuntimeException($this->conn->error);
        }
        if ($tipe !== '' && $data) {
            $stmt->bind_param($tipe, ...$data);
        }
        $stmt->execute();
        return $stmt;
    }

    public function rows($sql, $tipe = '', $data = [])
    {
        $stmt = $this->run($sql, $tipe, $data);
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    /**
     * Jalankan CALL procedure dan habiskan seluruh result set agar koneksi
     * tidak "out of sync".
     */
    protected function call($sql)
    {
        $result = $this->conn->query($sql);
        if ($result instanceof mysqli_result) {
            $result->free();
        }
        while ($this->conn->more_results() && $this->conn->next_result()) {
            if ($extra = $this->conn->store_result()) {
                $extra->free();
            }
        }
    }

    public function all()
    {
        $source = $this->view ?: $this->table;
        return $this->rows("SELECT * FROM `{$source}` ORDER BY `{$this->pk}` {$this->orderDir}");
    }

    public function find($id)
    {
        $source = $this->view ?: $this->table;
        $data = $this->rows(
            "SELECT * FROM `{$source}` WHERE `{$this->pk}` = ? LIMIT 1",
            'i',
            [$id]
        );
        return $data[0] ?? null;
    }

    public function count($where = '1')
    {
        $source = $this->view ?: $this->table;
        $hasil = $this->conn->query("SELECT COUNT(*) FROM `{$source}` WHERE $where");
        if ($hasil === false) {
            throw new RuntimeException($this->conn->error);
        }
        return (int) $hasil->fetch_row()[0];
    }

    public function hapus($id)
    {
        $this->run("DELETE FROM `{$this->table}` WHERE `{$this->pk}` = ?", 'i', [$id]);
    }

    public function label()
    {
        return $this->label !== '' ? $this->label : static::class;
    }

    public function entity()
    {
        return $this->entity !== '' ? $this->entity : strtolower(static::class);
    }

    public function primaryKey()
    {
        return $this->pk;
    }

    /** Definisi field untuk modal tambah/ubah. */
    public function fields()
    {
        return [];
    }

    /** Nilai baris untuk mengisi form edit. */
    public function rowForForm($row)
    {
        $out = [];
        foreach ($this->fields() as $f) {
            if ($f['type'] === 'password') {
                continue;
            }
            $out[$f['name']] = $row[$f['name']] ?? '';
        }
        $out['__id'] = $row[$this->pk] ?? '';
        return $out;
    }

    /** Simpan data. Model turunan wajib mengimplementasikan. */
    public function simpan($id, $d, $userId = null)
    {
        throw new RuntimeException('Simpan belum diimplementasikan untuk ' . static::class . '.');
    }

    /** Cek apakah function, procedure, dan trigger transaksi sudah terpasang. */
    public static function transaksiSiap()
    {
        static $siap = null;
        if ($siap !== null) {
            return $siap;
        }

        $rutin = [
            'fn_hitung_ppn', 'fn_stok_barang', 'fn_id_margin_aktif', 'fn_harga_jual',
            'sp_hitung_pengadaan', 'sp_hitung_penjualan', 'sp_buat_pengadaan',
            'sp_tambah_detail_pengadaan', 'sp_proses_penerimaan', 'sp_tambah_detail_penerimaan',
            'sp_buat_penjualan',
            'sp_tambah_detail_penjualan',
        ];
        $trigger = [
            'trg_detail_pengadaan_bi', 'trg_detail_pengadaan_ai', 'trg_detail_penerimaan_ai',
            'trg_detail_penjualan_bi', 'trg_detail_penjualan_ai',
        ];

        try {
            $conn = Database::connect();

            $place = implode(',', array_fill(0, count($rutin), '?'));
            $stmt = $conn->prepare("SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_NAME IN ($place)");
            $stmt->bind_param(str_repeat('s', count($rutin)), ...$rutin);
            $stmt->execute();
            $nRutin = (int) $stmt->get_result()->fetch_row()[0];
            $stmt->close();

            $place = implode(',', array_fill(0, count($trigger), '?'));
            $stmt = $conn->prepare("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME IN ($place)");
            $stmt->bind_param(str_repeat('s', count($trigger)), ...$trigger);
            $stmt->execute();
            $nTrigger = (int) $stmt->get_result()->fetch_row()[0];
            $stmt->close();

            $stmt = $conn->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'detail_penerimaan' AND COLUMN_NAME = 'iddetail_pengadaan'");
            $stmt->execute();
            $adaKolom = (int) $stmt->get_result()->fetch_row()[0] === 1;
            $stmt->close();

            $siap = ($nRutin === count($rutin) && $nTrigger === count($trigger) && $adaKolom);
        } catch (Throwable $e) {
            $siap = false;
        }

        return $siap;
    }
}
