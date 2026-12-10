<?php
class Penerimaan extends Model
{
    protected $view = 'logistik';
    protected $table = 'logistik';   // view sederhana
    protected $pk = 'idpenerimaan';
    protected $label = 'Penerimaan';
    protected $entity = 'penerimaan';
    protected $orderDir = 'DESC';

    /** Riwayat: satu baris per kejadian penerimaan/pembatalan. unit_terima = yang diterima pada kejadian itu. */
    public function all()
    {
        return $this->rows(
            "SELECT n.idpenerimaan, n.created_at AS tanggal, n.status, n.idpengadaan,
                    IFNULL(t.unit_terima, 0)   AS unit_terima,
                    IFNULL(t.nilai_terima, 0)  AS nilai_terima,
                    IFNULL(o.unit_pesan, 0)    AS unit_pesan,
                    c.nama_corp AS nama_vendor, u.username
               FROM logistik n
               LEFT JOIN procurement g ON g.idpengadaan = n.idpengadaan
               LEFT JOIN companies c ON c.idvendor = g.idvendor
               LEFT JOIN pengguna u ON u.iduser = n.iduser
               LEFT JOIN (SELECT idpenerimaan, SUM(jumlah) AS unit_terima, SUM(subtotal) AS nilai_terima
                            FROM logistik_detail GROUP BY idpenerimaan) t ON t.idpenerimaan = n.idpenerimaan
               LEFT JOIN (SELECT idpengadaan, SUM(jumlah) AS unit_pesan
                            FROM procurement_detail GROUP BY idpengadaan) o ON o.idpengadaan = n.idpengadaan
              ORDER BY n.idpenerimaan DESC"
        );
    }

    /** Barang yang diterima pada tiap penerimaan, dikelompokkan per idpenerimaan (modal detail riwayat). */
    public function detailMap()
    {
        $rows = $this->rows(
            "SELECT d.idpenerimaan, b.name AS nama, d.jumlah, d.harga_terima AS harga, d.subtotal
               FROM logistik_detail d
               JOIN products b ON b.idbarang = d.idbarang
              ORDER BY d.iddetail_penerimaan"
        );
        $map = [];
        foreach ($rows as $row) {
            $map[$row['idpenerimaan']][] = $row;
        }
        return $map;
    }

    /** Pengadaan yang masih menunggu (belum terpenuhi seluruhnya), termasuk yang sudah diterima sebagian. */
    public function menunggu()
    {
        $rows = $this->rows(
            "SELECT g.idpengadaan, g.`timestamp` AS tanggal,
                    g.subtotal AS subtotal_nilai, g.ppn, g.total AS total_nilai,
                    c.nama_corp AS nama_vendor, u.username,
                    IFNULL(o.unit_pesan, 0) AS unit_pesan,
                    IFNULL(t.unit_sudah, 0) AS unit_sudah
               FROM procurement g
               LEFT JOIN companies c ON c.idvendor = g.idvendor
               LEFT JOIN pengguna u ON u.iduser = g.iduser
               LEFT JOIN (SELECT idpengadaan, SUM(jumlah) AS unit_pesan
                            FROM procurement_detail GROUP BY idpengadaan) o ON o.idpengadaan = g.idpengadaan
               LEFT JOIN (SELECT n.idpengadaan, SUM(d.jumlah) AS unit_sudah
                            FROM logistik_detail d
                            JOIN logistik n ON n.idpenerimaan = d.idpenerimaan
                           GROUP BY n.idpengadaan) t ON t.idpengadaan = g.idpengadaan
              WHERE g.status = 'P'
              ORDER BY g.idpengadaan DESC"
        );

        $lines = (new Pengadaan())->detailMap();
        $sisa  = $this->barisSisa();
        foreach ($rows as &$row) {
            $id = $row['idpengadaan'];
            $row['lines'] = $lines[$id] ?? [];
            $row['sisa_lines'] = array_values(array_filter($sisa[$id] ?? [], function ($l) {
                return $l['sisa'] > 0;
            }));
        }
        unset($row);

        return $rows;
    }

    /**
     * Baris pengadaan beserta jumlah dipesan, yang sudah diterima, dan sisanya.
     * Dikelompokkan per idpengadaan; $idpengadaan = null untuk semua pengadaan.
     */
    private function barisSisa($idpengadaan = null)
    {
        $sql = "SELECT d.idpengadaan, d.iddetail_pengadaan AS iddetail, b.name AS nama,
                       d.jumlah AS dipesan, IFNULL(t.terima, 0) AS sudah,
                       d.jumlah - IFNULL(t.terima, 0) AS sisa, d.hargasatu AS harga
                  FROM procurement_detail d
                  JOIN products b ON b.idbarang = d.idbarang
                  LEFT JOIN (SELECT iddetail_pengadaan, SUM(jumlah) AS terima
                               FROM logistik_detail GROUP BY iddetail_pengadaan) t
                         ON t.iddetail_pengadaan = d.iddetail_pengadaan";
        if ($idpengadaan === null) {
            $baris = $this->rows($sql . " ORDER BY d.iddetail_pengadaan");
        } else {
            $baris = $this->rows($sql . " WHERE d.idpengadaan = ? ORDER BY d.iddetail_pengadaan", 'i', [$idpengadaan]);
        }

        $map = [];
        foreach ($baris as $b) {
            $map[$b['idpengadaan']][] = [
                'id'      => (int) $b['iddetail'],
                'nama'    => $b['nama'],
                'dipesan' => (int) $b['dipesan'],
                'sudah'   => (int) $b['sudah'],
                'sisa'    => (int) $b['sisa'],
                'harga'   => (int) $b['harga'],
            ];
        }
        return $map;
    }

    /**
     * $aksi: 'A' = terima, 'C' = batalkan sisa pengadaan.
     * $diterima: untuk 'A', peta iddetail_pengadaan => jumlah yang diterima sekarang
     *            (0 sampai sisa yang belum diterima; 0 = belum datang, tetap menunggu).
     * Pengadaan baru berstatus Diterima setelah seluruh barang terpenuhi.
     * Mengembalikan ['id' => idpenerimaan, 'diterima' => unit diterima sekarang,
     *                'sisa' => unit yang masih menunggu setelah proses ini].
     */
    public function proses($idpengadaan, $userId, $aksi, array $diterima = [])
    {
        if (!in_array($aksi, ['A', 'C'], true)) {
            throw new Exception('Aksi penerimaan tidak valid.');
        }

        $jumlah = [];
        $terima = 0;
        $sisa = 0;
        if ($aksi === 'A') {
            [$jumlah, $terima, $sisa] = $this->periksaJumlah((int) $idpengadaan, $diterima);
        }

        $this->conn->begin_transaction();
        try {
            $this->call(
                "CALL sp_proses_penerimaan(" . (int) $idpengadaan . ", " . (int) $userId
                . ", '" . $aksi . "', @id_penerimaan)"
            );
            $id = (int) $this->conn->query('SELECT @id_penerimaan')->fetch_row()[0];

            foreach ($jumlah as $iddetail => $qty) {
                if ($qty > 0) {
                    $this->call(
                        'CALL sp_tambah_detail_penerimaan(' . (int) $id . ', ' . (int) $iddetail . ', ' . (int) $qty . ')'
                    );
                }
            }

            $this->conn->commit();
            return ['id' => $id, 'diterima' => $terima, 'sisa' => $sisa];
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    /**
     * Pastikan jumlah diterima tiap baris valid (bilangan bulat 0..sisa) dan
     * minimal satu unit diterima. Pemeriksaan akhir tetap di procedure database.
     * Mengembalikan [peta jumlah, unit diterima sekarang, unit yang masih menunggu].
     */
    private function periksaJumlah($idpengadaan, array $diterima)
    {
        $baris = $this->barisSisa($idpengadaan)[$idpengadaan] ?? [];
        if (!$baris) {
            throw new Exception('Pengadaan tidak ditemukan.');
        }

        $hasil = [];
        $sisaTotal = 0;
        $terima = 0;
        foreach ($baris as $b) {
            if ($b['sisa'] <= 0) {
                continue;   // baris ini sudah terpenuhi
            }
            $raw = isset($diterima[$b['id']]) ? trim((string) $diterima[$b['id']]) : '';
            if ($raw === '' || !ctype_digit($raw)) {
                throw new Exception('Isi jumlah diterima untuk ' . $b['nama'] . ' (angka 0 atau lebih).');
            }
            $qty = (int) $raw;
            if ($qty > $b['sisa']) {
                throw new Exception(
                    'Jumlah diterima ' . $b['nama'] . ' melebihi sisa yang belum diterima (' . $b['sisa'] . ').'
                );
            }
            $hasil[$b['id']] = $qty;
            $sisaTotal += $b['sisa'];
            $terima    += $qty;
        }

        if (!$hasil) {
            throw new Exception('Tidak ada sisa barang yang menunggu diterima.');
        }
        if ($terima === 0) {
            throw new Exception('Minimal satu barang harus diterima. Jika tidak ada yang datang, pilih Batalkan.');
        }

        return [$hasil, $terima, $sisaTotal - $terima];
    }
}
