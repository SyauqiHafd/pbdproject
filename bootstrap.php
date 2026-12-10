<?php
// =====================================================================
//  Bootstrap aplikasi (tanpa folder Core).
//  Semua helper ditulis prosedural agar mudah dipakai dari view mana pun.
// =====================================================================
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Class dimuat otomatis dari folder Model dan Controller
spl_autoload_register(function ($class) {
    foreach (['Model', 'Controller'] as $folder) {
        $file = __DIR__ . '/' . $folder . '/' . strtolower($class) . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

const JENIS      = ['S' => 'Solid', 'L' => 'Liquid', 'G' => 'Gas'];
const BADAN      = ['P' => 'PT', 'C' => 'CV', 'U' => 'UD', 'D' => 'Toko'];
const STATUS     = ['P' => 'Menunggu', 'A' => 'Diterima', 'C' => 'Dibatalkan'];
const JENIS_STOK = ['T' => 'Penerimaan', 'J' => 'Penjualan', 'R' => 'Retur'];

// ---------------------------------------------------------------------
// Teks & angka
// ---------------------------------------------------------------------
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function angka($n)
{
    return number_format((float) $n, 0, ',', '.');
}

function rupiah($n)
{
    return 'Rp ' . angka($n);
}

function json_attr($value)
{
    return e(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG));
}

function inisial($s)
{
    $s = (string) $s;
    if ($s === '') {
        return '?';
    }
    $first = function_exists('mb_substr') ? mb_substr($s, 0, 1, 'UTF-8') : $s[0];
    return function_exists('mb_strtoupper') ? mb_strtoupper($first, 'UTF-8') : strtoupper($first);
}

function potong($s, $max)
{
    $s = (string) $s;
    $len = function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
    if ($len <= $max) {
        return $s;
    }
    return function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
}

// ---------------------------------------------------------------------
// Pesan & navigasi
// ---------------------------------------------------------------------
function pesan($tipe, $teks)
{
    $_SESSION['flash'][] = ['type' => $tipe, 'message' => $teks];
}

function ambil_pesan()
{
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

function pindah($url)
{
    header('Location: ' . $url);
    exit;
}

// ---------------------------------------------------------------------
// CSRF
// ---------------------------------------------------------------------
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function cek_csrf($token)
{
    return is_string($token)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

// ---------------------------------------------------------------------
// Ikon SVG inline (gaya garis, 24x24)
// ---------------------------------------------------------------------
function ikon($name, $size = 18)
{
    static $paths = [
        'home'     => '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
        'box'      => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
        'ruler'    => '<path d="M3 17 17 3l4 4L7 21z"/><path d="m7 13 2 2M10 10l2 2M13 7l2 2"/>',
        'building' => '<path d="M4 21V5a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v16"/><path d="M14 9h5a1 1 0 0 1 1 1v11M2 21h20M8 8h2M8 12h2M8 16h2"/>',
        'percent'  => '<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/>',
        'shield'   => '<path d="M12 3 4 6v6c0 4.5 3.2 7.8 8 9 4.8-1.2 8-4.5 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'receipt'  => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>',
        'search'   => '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4-4"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'logout'   => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="m10 17-5-5 5-5M5 12h11"/>',
        'check'    => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'slash'    => '<circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>',
        'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
        'trash'    => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        'clipboard'=> '<rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12h6M9 16h4"/>',
        'chevron'  => '<path d="m6 9 6 6 6-6"/>',
        'cart'     => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h2.5l2 11h10.5l2-8H6.5"/>',
        'inbox'    => '<path d="m3 13 3-8h12l3 8v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M3 13h5l1 3h6l1-3h5"/>',
        'undo'     => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
        'layers'   => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 12.5 9 5 9-5"/>',
        'x'        => '<path d="M6 6l12 12M18 6 6 18"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];
    $body = $paths[$name] ?? '';
    return '<svg class="icon" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" '
        . 'stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $body . '</svg>';
}

// ---------------------------------------------------------------------
// Label tampilan
// ---------------------------------------------------------------------
function label_jenis($kode)
{
    return JENIS[$kode] ?? (string) $kode;
}

function label_badan($kode)
{
    return BADAN[$kode] ?? (string) $kode;
}

function label_status($aktif, $on = 'Aktif', $off = 'Nonaktif')
{
    return $aktif
        ? '<span class="pill pill-on">' . ikon('check', 15) . e($on) . '</span>'
        : '<span class="pill pill-off">' . ikon('slash', 15) . e($off) . '</span>';
}

function label_angka($v)
{
    return ($v === null || $v === '') ? '-' : number_format((float) $v, 0, ',', '.');
}

function label_dash($v)
{
    return ($v === null || $v === '') ? '-' : e($v);
}

function label_status_transaksi($kode)
{
    switch ($kode) {
        case 'P':
            return '<span class="pill pill-warn">' . ikon('clock', 15) . 'Menunggu</span>';
        case 'A':
            return label_status(true, 'Diterima');
        case 'C':
            return label_status(false, 'Dibatalkan');
    }
    return e($kode);
}

function label_jenis_stok($kode)
{
    return JENIS_STOK[$kode] ?? (string) $kode;
}

function label_rupiah($v)
{
    return 'Rp ' . number_format((float) $v, 0, ',', '.');
}

// ---------------------------------------------------------------------
// Potongan HTML yang dipakai berulang
// ---------------------------------------------------------------------
function baris_aksi($entity, $formRow, $id, $name)
{
    return '<td class="px-4 py-2 actions">'
        . '<button type="button" class="link-btn" data-edit="' . e($entity) . '" data-row="' . json_attr($formRow) . '">Edit</button>'
        . '<button type="button" class="link-btn link-danger" data-delete="' . e($entity)
        . '" data-id="' . e($id) . '" data-name="' . e($name) . '">Hapus</button>'
        . '</td>';
}

function detail_attr($title, $sub, $lines, $totals)
{
    $rows = [];
    foreach ($lines as $l) {
        $rows[] = [(string) $l['nama'], label_angka($l['jumlah']), label_rupiah($l['harga']), label_rupiah($l['subtotal'])];
    }
    return json_attr(['title' => $title, 'sub' => $sub, 'lines' => $rows, 'totals' => $totals]);
}
