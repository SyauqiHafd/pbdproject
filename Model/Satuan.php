<?php
class Satuan extends Model
{
    protected $view = 'skala';
    protected $table = 'skala';   
    protected $pk = 'idsatuan';
    protected $label = 'Satuan';
    protected $entity = 'satuan';

    public function fields()
    {
        return [
            ['name' => 'name',   'label' => 'Nama Satuan', 'type' => 'text', 'required' => true, 'max' => 45],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => true,
             'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        ];
    }

    public function simpan($id, $d, $userId = null)
    {
        $name   = trim((string) ($d['name'] ?? ''));
        $status = (int) ($d['status'] ?? 0);
        if ($name === '') {
            throw new Exception('Nama satuan wajib diisi.');
        }

        if ($id == 0) {
            $this->run("INSERT INTO `skala` (`name`, `status`) VALUES (?, ?)", 'si', [$name, $status]);
        } else {
            $this->run("UPDATE `skala` SET `name` = ?, `status` = ? WHERE `idsatuan` = ?", 'sii', [$name, $status, $id]);
        }
    }

    
    public function options()
    {
        $out = [];
        foreach ($this->all() as $row) {
            $out[$row['idsatuan']] = $row['name'];
        }
        return $out;
    }

    
    public function optionsByName()
    {
        $out = [];
        foreach ($this->all() as $row) {
            $out[$row['name']] = $row['idsatuan'];
        }
        return $out;
    }
}
