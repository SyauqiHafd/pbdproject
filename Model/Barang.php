<?php
class Barang extends Model
{
    protected $view = 'products';   // view kompleks: hanya SELECT
    protected $table = 'barang';    // tulis ke tabel asli
    protected $pk = 'idbarang';
    protected $label = 'Barang';
    protected $entity = 'barang';

    public function fields()
    {
        return [
            ['name' => 'name',   'label' => 'Nama Barang', 'type' => 'text', 'required' => true, 'max' => 45],
            ['name' => 'jenis',  'label' => 'Jenis', 'type' => 'select', 'required' => true,
             'options' => ['S' => 'Solid', 'L' => 'Liquid', 'G' => 'Gas']],
            ['name' => 'satuan', 'label' => 'Satuan', 'type' => 'select', 'required' => true,
             'options' => (new Satuan())->options()],
            ['name' => 'harga',  'label' => 'Harga', 'type' => 'number', 'required' => true,
             'min' => 0, 'step' => 1],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true,
             'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        ];
    }

    public function rowForForm($row)
    {
        $satuan = (new Satuan())->optionsByName();

        return [
            'name'   => $row['name'] ?? '',
            'jenis'  => $row['jenis'] ?? '',
            'satuan' => $satuan[$row['satuan'] ?? ''] ?? '',
            'harga'  => $row['harga'] ?? 0,
            'status' => $row['status'] ?? 1,
            '__id'   => $row['idbarang'] ?? '',
        ];
    }

    public function simpan($id, $d, $userId = null)
    {
        $nama    = trim((string) ($d['name'] ?? ''));
        $jenis   = (string) ($d['jenis'] ?? '');
        $idsatuan = (int) ($d['satuan'] ?? 0);
        $harga   = (int) ($d['harga'] ?? 0);
        $status  = (int) ($d['status'] ?? 0);

        if ($nama === '') {
            throw new Exception('Nama barang wajib diisi.');
        }
        if (!in_array($jenis, ['S', 'L', 'G'], true)) {
            throw new Exception('Jenis barang tidak valid.');
        }
        if ($idsatuan <= 0 || !(new Satuan())->find($idsatuan)) {
            throw new Exception('Satuan tidak valid.');
        }
        if ($harga < 0) {
            throw new Exception('Harga tidak boleh negatif.');
        }

        if ($id == 0) {
            $this->run(
                "INSERT INTO `barang` (jenis, nama, status, harga, idsatuan) VALUES (?, ?, ?, ?, ?)",
                'ssiii',
                [$jenis, $nama, $status, $harga, $idsatuan]
            );
        } else {
            $this->run(
                "UPDATE `barang` SET jenis = ?, nama = ?, status = ?, harga = ?, idsatuan = ? WHERE idbarang = ?",
                'ssiiii',
                [$jenis, $nama, $status, $harga, $idsatuan, $id]
            );
        }
    }

    public function aktif()
    {
        return $this->rows("SELECT idbarang, name AS nama, harga, satuan FROM products WHERE status = 1 ORDER BY name");
    }

    public function countActive()
    {
        return $this->count('status = 1');
    }

    /** idbarang => nama. */
    public function options()
    {
        $out = [];
        foreach ($this->all() as $row) {
            $out[$row['idbarang']] = $row['name'];
        }
        return $out;
    }
}
