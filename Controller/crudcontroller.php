<?php
class CrudController
{
    public function handle()
    {
        $user = (new AuthController())->cek('admin');

        if (!cek_csrf($_POST['csrf'] ?? null)) {
            pesan('error', 'Sesi form kedaluwarsa, silakan ulangi.');
            pindah('dashboard_admin.php');
        }

        $daftar = [
            'barang'   => 'Barang',
            'satuan'   => 'Satuan',
            'vendor'   => 'Vendor',
            'margin'   => 'Margin',
            'pengguna' => 'Pengguna',
            'role'     => 'Role',
        ];
        $entity = $_POST['entity'] ?? '';
        if (!isset($daftar[$entity])) {
            pesan('error', 'Jenis data tidak dikenali.');
            pindah('dashboard_admin.php');
        }

        $kelas = $daftar[$entity];
        $model = new $kelas();
        $id    = (int) ($_POST['id'] ?? 0);
        $aksi  = $_POST['action'] ?? 'create';

        try {
            if ($aksi === 'delete') {
                if ($entity === 'pengguna' && $id === (int) $user['id']) {
                    throw new Exception('Akun yang sedang login tidak dapat dihapus.');
                }
                $model->hapus($id);
                pesan('success', 'Data berhasil dihapus.');
            } else {
                $model->simpan($id, $_POST, $user['id']);
                pesan('success', 'Data berhasil disimpan.');
            }
        } catch (Throwable $e) {
            $code = (int) $e->getCode();
            if ($code === 1451) {
                pesan('error', 'Data tidak dapat dihapus karena masih dipakai data lain.');
            } elseif ($code === 1452) {
                pesan('error', 'Data referensi yang dipilih tidak valid.');
            } elseif ($code === 1062) {
                pesan('error', 'Data sudah ada (duplikat).');
            } else {
                pesan('error', $e->getMessage());
            }
        }

        pindah('dashboard_admin.php?menu=' . $entity);
    }
}
