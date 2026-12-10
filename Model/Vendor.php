<?php
class Vendor extends Model
{
    protected $view = 'companies';
    protected $table = 'companies';   // view sederhana
    protected $pk = 'idvendor';
    protected $label = 'Vendor';
    protected $entity = 'vendor';

    public function fields()
    {
        return [
            ['name' => 'nama_corp', 'label' => 'Nama Vendor', 'type' => 'text', 'required' => true, 'max' => 100],
            ['name' => 'badan',     'label' => 'Badan Hukum', 'type' => 'select', 'required' => true,
             'options' => ['P' => 'PT', 'C' => 'CV', 'U' => 'UD', 'D' => 'Toko']],
            ['name' => 'status',    'label' => 'Status', 'type' => 'select', 'required' => true,
             'options' => ['Y' => 'Aktif', 'N' => 'Tidak Aktif']],
        ];
    }

    public function simpan($id, $d, $userId = null)
    {
        $nama  = trim((string) ($d['nama_corp'] ?? ''));
        $badan = (string) ($d['badan'] ?? '');
        $stat  = (string) ($d['status'] ?? 'Y');
        if ($nama === '') {
            throw new Exception('Nama vendor wajib diisi.');
        }

        if ($id == 0) {
            $this->run("INSERT INTO `companies` (`nama_corp`, `badan`, `status`) VALUES (?, ?, ?)", 'sss',
                [$nama, $badan, $stat]);
        } else {
            $this->run("UPDATE `companies` SET `nama_corp` = ?, `badan` = ?, `status` = ? WHERE `idvendor` = ?", 'sssi',
                [$nama, $badan, $stat, $id]);
        }
    }

    public function aktif()
    {
        return $this->rows("SELECT idvendor, nama_corp, badan FROM companies WHERE status = 'Y' ORDER BY nama_corp");
    }
}
