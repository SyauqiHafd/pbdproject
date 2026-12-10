<?php
class Role extends Model
{
    protected $view = 'roles';
    protected $table = 'roles';   // view sederhana
    protected $pk = 'idrole';
    protected $label = 'Role';
    protected $entity = 'role';

    public function fields()
    {
        return [
            ['name' => 'nama_role', 'label' => 'Nama Role', 'type' => 'text', 'required' => true, 'max' => 100],
        ];
    }

    public function simpan($id, $d, $userId = null)
    {
        $nama = trim((string) ($d['nama_role'] ?? ''));
        if ($nama === '') {
            throw new Exception('Nama role wajib diisi.');
        }

        if ($id == 0) {
            $this->run("INSERT INTO `roles` (`nama_role`) VALUES (?)", 's', [$nama]);
        } else {
            $this->run("UPDATE `roles` SET `nama_role` = ? WHERE `idrole` = ?", 'si', [$nama, $id]);
        }
    }

    /** idrole => nama_role. */
    public function options()
    {
        $out = [];
        foreach ($this->all() as $row) {
            $out[$row['idrole']] = $row['nama_role'];
        }
        return $out;
    }

    /** nama_role => nama_role. */
    public function names()
    {
        $out = [];
        foreach ($this->all() as $row) {
            $out[$row['nama_role']] = $row['nama_role'];
        }
        return $out;
    }

    public static function kind($namaRole)
    {
        $n = strtolower((string) $namaRole);
        if (strpos($n, 'admin') !== false) {
            return 'admin';
        }
        if (strpos($n, 'kasir') !== false) {
            return 'kasir';
        }
        if (strpos($n, 'staff') !== false || strpos($n, 'staf') !== false) {
            return 'staff';
        }
        return null;
    }
}
