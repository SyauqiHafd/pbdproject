<?php
class AuthController
{
    /** Kembalikan pesan error, atau '' kalau login berhasil. */
    public function login($username, $password)
    {
        $username = trim((string) $username);
        if ($username === '' || (string) $password === '') {
            return 'Username dan password wajib diisi.';
        }

        $user = (new Pengguna())->cari($username);
        if (!$user || !$this->verifyPassword((string) $password, (string) $user['passw'])) {
            usleep(300000);
            return 'Username atau password salah.';
        }

        $kind = Role::kind($user['role']);
        if ($kind === null) {
            return 'Role akun ini tidak diizinkan masuk.';
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'        => (int) $user['iduser'],
            'username'  => $user['username'],
            'role'      => $kind,
            'role_name' => $user['role'],
            'home'      => $kind === 'admin' ? 'dashboard_admin.php' : 'dashboard_kasir.php',
        ];

        return '';
    }

    /**
     * Pastikan sudah login. $roles boleh string atau array.
     * Kalau role tidak sesuai, kembalikan ke halaman asal user.
     */
    public function cek($roles = '')
    {
        if (!isset($_SESSION['user'])) {
            pindah('login.php');
        }

        $user = $_SESSION['user'];
        if ($roles !== '') {
            $allowed = is_array($roles) ? $roles : [$roles];
            if (!in_array($user['role'], $allowed, true)) {
                pindah($user['home']);
            }
        }
        return $user;
    }

    public static function homeFor($user)
    {
        return $user['role'] === 'admin' ? 'dashboard_admin.php' : 'dashboard_kasir.php';
    }

    public function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Dukung bcrypt/argon2, hash lama (md5/sha1/sha256), dan teks biasa. */
    private function verifyPassword($input, $stored)
    {
        if ($stored === '') {
            return false;
        }
        if (preg_match('/^\$(2[abxy]|argon2i|argon2id)\$/', $stored)) {
            return password_verify($input, $stored);
        }
        if (ctype_xdigit($stored)) {
            $len = strlen($stored);
            if ($len === 32) {
                return hash_equals(strtolower($stored), md5($input));
            }
            if ($len === 40) {
                return hash_equals(strtolower($stored), sha1($input));
            }
            if ($len === 64) {
                return hash_equals(strtolower($stored), hash('sha256', $input));
            }
        }
        return hash_equals($stored, $input);
    }
}
