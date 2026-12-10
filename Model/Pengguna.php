<?php
class Pengguna extends Model
{
    protected $view = 'pengguna';       // view kompleks: hanya SELECT
    protected $table = 'user';          // tulis ke tabel asli
    protected $pk = 'iduser';
    protected $label = 'Pengguna';
    protected $entity = 'pengguna';

    public function fields()
    {
        return [
            ['name' => 'username', 'label' => 'Username', 'type' => 'text', 'required' => true, 'max' => 45],
            ['name' => 'passw',    'label' => 'Password', 'type' => 'password', 'required' => true, 'max' => 72],
            ['name' => 'role',     'label' => 'Role', 'type' => 'select', 'required' => true,
             'options' => (new Role())->options()],
        ];
    }

    public function rowForForm($row)
    {
        $roles = (new Role())->options();
        $idrole = array_search((string) ($row['role'] ?? ''), array_map('strval', $roles), true);

        return [
            'username' => $row['username'] ?? '',
            'role'     => $idrole === false ? '' : $idrole,
            '__id'     => $row['iduser'] ?? '',
        ];
    }

    public function simpan($id, $d, $userId = null)
    {
        $username = trim((string) ($d['username'] ?? ''));
        $password = (string) ($d['passw'] ?? '');
        $idrole   = (int) ($d['role'] ?? 0);

        if ($username === '') {
            throw new Exception('Username wajib diisi.');
        }
        if ($idrole <= 0 || !(new Role())->find($idrole)) {
            throw new Exception('Role tidak valid.');
        }

        $dup = $this->rows(
            "SELECT iduser FROM pengguna WHERE username = ? AND iduser <> ?",
            'si',
            [$username, $id == 0 ? -1 : (int) $id]
        );
        if ($dup) {
            throw new Exception('Username sudah dipakai.');
        }

        if ($id == 0) {
            if ($password === '') {
                throw new Exception('Password wajib diisi.');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $this->run("INSERT INTO `user` (username, password, idrole) VALUES (?, ?, ?)", 'ssi',
                [$username, $hash, $idrole]);
        } elseif ($password === '') {
            $this->run("UPDATE `user` SET username = ?, idrole = ? WHERE iduser = ?", 'sii',
                [$username, $idrole, $id]);
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $this->run("UPDATE `user` SET username = ?, password = ?, idrole = ? WHERE iduser = ?", 'ssii',
                [$username, $hash, $idrole, $id]);
        }
    }

    /** Dipakai saat login. */
    public function cari($username)
    {
        $hasil = $this->rows(
            "SELECT iduser, username, passw, role FROM pengguna WHERE username = ? LIMIT 1",
            's',
            [$username]
        );
        return $hasil ? $hasil[0] : null;
    }
}
