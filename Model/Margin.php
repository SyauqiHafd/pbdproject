<?php
class Margin extends Model
{
    protected $view = 'margins';              // view kompleks: hanya SELECT
    protected $table = 'margin_penjualan';    // tulis ke tabel asli
    protected $pk = 'idmargin_penjualan';
    protected $label = 'Margin';
    protected $entity = 'margin';

    public function fields()
    {
        return [
            ['name' => 'persen', 'label' => 'Margin (%)', 'type' => 'number', 'required' => true,
             'min' => 0, 'max' => 100, 'step' => '0.01'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true,
             'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        ];
    }

    public function simpan($id, $d, $userId = null)
    {
        $persen = (float) ($d['persen'] ?? 0);
        $status = (int) ($d['status'] ?? 0);
        if ($persen < 0 || $persen > 100) {
            throw new Exception('Margin harus antara 0 sampai 100.');
        }

        if ($id == 0) {
            $this->run(
                "INSERT INTO `margin_penjualan` (persen, status, iduser, created_at) VALUES (?, ?, ?, NOW())",
                'dii',
                [$persen, $status, (int) $userId]
            );
        } else {
            $this->run(
                "UPDATE `margin_penjualan` SET persen = ?, status = ?, iduser = ?, updated_at = NOW() WHERE idmargin_penjualan = ?",
                'diii',
                [$persen, $status, (int) $userId, $id]
            );
        }
    }

    /** Persen margin yang sedang berlaku (null kalau belum ada). */
    public function persenAktif()
    {
        $hasil = $this->rows(
            "SELECT persen FROM margins WHERE idmargin_penjualan = fn_id_margin_aktif()"
        );
        return $hasil ? (float) $hasil[0]['persen'] : null;
    }

    public function currentPercent()
    {
        return $this->persenAktif();
    }

    public function countActive()
    {
        return $this->count('status = 1');
    }
}
