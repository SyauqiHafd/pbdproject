<?php
class TransaksiController
{
    private const AKSI = [
        'pengadaan_buat'    => ['menu' => 'pengadaan',  'roles' => ['admin', 'staff']],
        'penerimaan_terima' => ['menu' => 'penerimaan', 'roles' => ['admin', 'staff']],
        'penerimaan_batal'  => ['menu' => 'penerimaan', 'roles' => ['admin', 'staff']],
        'penjualan_buat'    => ['menu' => 'penjualan',  'roles' => ['admin', 'kasir']],
    ];

    public function handle()
    {
        $user = (new AuthController())->cek();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->kembali($user, 'dashboard');
        }

        $aksi = $_POST['aksi'] ?? '';
        if (!isset(self::AKSI[$aksi])) {
            pesan('error', 'Aksi transaksi tidak dikenali.');
            $this->kembali($user, 'dashboard');
        }

        $menu = self::AKSI[$aksi]['menu'];
        if (!in_array($user['role'], self::AKSI[$aksi]['roles'], true)) {
            pesan('error', 'Anda tidak memiliki akses untuk aksi ini.');
            $this->kembali($user, $menu);
        }

        if (!cek_csrf($_POST['csrf'] ?? null)) {
            pesan('error', 'Sesi form kedaluwarsa, silakan ulangi.');
            $this->kembali($user, $menu);
        }

        try {
            if ($aksi === 'pengadaan_buat') {
                $this->pengadaanBuat($user);
            } elseif ($aksi === 'penjualan_buat') {
                $this->penjualanBuat($user);
            } else {
                $this->penerimaanProses($user, $aksi === 'penerimaan_terima');
            }
        } catch (Throwable $e) {
            pesan('error', $this->pesanDatabase($e));
        }

        $this->kembali($user, $menu);
    }

    private function pengadaanBuat($user)
    {
        $vendor = trim((string) ($_POST['vendor'] ?? ''));
        if (!ctype_digit($vendor) || (int) $vendor <= 0) {
            throw new Exception('Pilih vendor terlebih dahulu.');
        }

        $id = (new Pengadaan())->buat((int) $user['id'], (int) $vendor, $this->items());
        pesan('success', "Pengadaan #$id dibuat dan menunggu penerimaan.");
    }

    private function penerimaanProses($user, $terima)
    {
        $id = trim((string) ($_POST['id'] ?? ''));
        if (!ctype_digit($id) || (int) $id <= 0) {
            throw new Exception('Pengadaan tidak valid.');
        }

        $diterima = [];
        if ($terima) {
            $diterima = $_POST['diterima'] ?? [];
            if (!is_array($diterima)) {
                throw new Exception('Jumlah diterima tidak valid.');
            }
        }

        $hasil = (new Penerimaan())->proses((int) $id, (int) $user['id'], $terima ? 'A' : 'C', $diterima);

        if (!$terima) {
            pesan('success', "Pengadaan #$id ditutup. Sisa yang belum diterima dibatalkan.");
        } elseif ($hasil['sisa'] > 0) {
            pesan('success', sprintf(
                'Pengadaan #%d: %s unit diterima, %s unit masih menunggu.',
                $id,
                angka($hasil['diterima']),
                angka($hasil['sisa'])
            ));
        } else {
            pesan('success', "Pengadaan #$id diterima penuh. Stok sudah masuk ke kartu stok.");
        }
    }

    private function penjualanBuat($user)
    {
        $model = new Penjualan();
        $id    = $model->buat((int) $user['id'], $this->items());
        $nota  = $model->nota($id);

        $_SESSION['nota'] = $id;
        if ($nota) {
            pesan('success', sprintf(
                'Penjualan #%d berhasil: %s barang, total %s.',
                $id,
                angka($nota['jumlah_barang']),
                rupiah($nota['header']['total_nilai'])
            ));
        } else {
            pesan('success', "Penjualan #$id berhasil.");
        }
    }

    /** Ambil baris barang dan jumlah dari form; baris kosong dilewati. */
    private function items()
    {
        $barang = $_POST['barang'] ?? [];
        $jumlah = $_POST['jumlah'] ?? [];
        if (!is_array($barang) || !is_array($jumlah)) {
            return [];
        }

        $items = [];
        foreach ($barang as $i => $idbarang) {
            $idbarang = trim((string) $idbarang);
            $qty      = trim((string) ($jumlah[$i] ?? ''));
            if ($idbarang === '' && $qty === '') {
                continue;
            }
            if (!ctype_digit($idbarang) || !ctype_digit($qty) || (int) $qty < 1) {
                throw new Exception('Setiap baris wajib berisi barang dan jumlah minimal 1.');
            }
            $items[] = [(int) $idbarang, (int) $qty];
        }

        if (!$items) {
            throw new Exception('Tambahkan minimal satu barang.');
        }
        return $items;
    }

    private function kembali($user, $menu)
    {
        $tujuan = $menu === 'dashboard' ? '' : '?menu=' . urlencode($menu);
        pindah(AuthController::homeFor($user) . $tujuan);
    }

    private function pesanDatabase($e)
    {
        $code = (int) $e->getCode();
        if (method_exists($e, 'getSqlState') && $e->getSqlState() === '45000') {
            return $e->getMessage();
        }

        switch ($code) {
            case 1644:
                return $e->getMessage();
            case 1305:
                return 'Function/procedure/trigger transaksi belum terpasang. Impor database/proyek_uts.sql.';
            case 1451:
                return 'Data tidak dapat diubah karena masih dipakai oleh data lain.';
            case 1452:
                return 'Data yang dipilih (referensi) tidak valid.';
            case 1062:
                return 'Data sudah ada (duplikat). Coba ulangi.';
        }

        return 'Gagal memproses transaksi: ' . potong($e->getMessage(), 200);
    }
}
