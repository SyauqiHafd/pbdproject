<?php
require_once __DIR__ . '/bootstrap.php';

$user = (new AuthController())->cek(['staff', 'kasir']);
$isStaff = $user['role'] === 'staff';
$isKasir = $user['role'] === 'kasir';

$barang     = new Barang();
$pengadaan  = new Pengadaan();
$penerimaan = new Penerimaan();
$penjualan  = new Penjualan();
$kartustok  = new KartuStok();

$home = $isStaff
    ? (new DashboardController($user))->staff()
    : (new DashboardController($user))->kasir();

$modals = [];
$transaksiModals = true;

$transaksi = [];
if ($isStaff) {
    $transaksi = [
        ['key' => 'pengadaan',  'label' => 'Pengadaan'],
        ['key' => 'penerimaan', 'label' => 'Penerimaan'],
        ['key' => 'kartustok',  'label' => 'Kartu Stok'],
    ];
} else {
    $transaksi = [
        ['key' => 'penjualan', 'label' => 'Penjualan'],
        ['key' => 'kartustok', 'label' => 'Kartu Stok'],
    ];
}

$menus = [
    ['heading' => null, 'items' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
    ]],
];

if ($isStaff) {
    $menus[] = ['heading' => 'Menu Staff', 'items' => [
        ['key' => 'barang', 'label' => 'Barang', 'icon' => 'box'],
    ]];
}

$menus[] = ['heading' => 'Transaksi', 'items' => [
    ['key' => 'transaksi', 'label' => 'Transaksi', 'icon' => 'clipboard', 'children' => $transaksi],
]];

$keys = ['dashboard', 'kartustok'];
if ($isStaff) {
    $keys[] = 'barang';
    $keys[] = 'pengadaan';
    $keys[] = 'penerimaan';
}
if ($isKasir) {
    $keys[] = 'penjualan';
}

$active = in_array($_GET['menu'] ?? '', $keys, true) ? $_GET['menu'] : 'dashboard';

$pageTitle         = $isStaff ? 'Dashboard Staff' : 'Dashboard Kasir';
$roleChip          = ($isStaff ? 'Staff: ' : 'Kasir: ') . ucfirst($user['username']);
$searchPlaceholder = $isStaff ? 'Cari barang...' : 'Cari penjualan...';

include __DIR__ . '/View/layout/header.php';
?>

      <section id="menu-dashboard" class="menu-page<?= $active === 'dashboard' ? '' : ' hidden' ?>">
        <?php include __DIR__ . '/View/partials/home.php'; ?>
      </section>

      <?php if ($isStaff): ?>
      <section id="menu-barang" class="menu-page<?= $active === 'barang' ? '' : ' hidden' ?>">
        <?php include __DIR__ . '/View/barangk.php'; ?>
      </section>

      <section id="menu-pengadaan" class="menu-page<?= $active === 'pengadaan' ? '' : ' hidden' ?>">
        <?php include __DIR__ . '/View/pengadaan.php'; ?>
      </section>

      <section id="menu-penerimaan" class="menu-page<?= $active === 'penerimaan' ? '' : ' hidden' ?>">
        <?php include __DIR__ . '/View/penerimaan.php'; ?>
      </section>
      <?php endif; ?>

      <?php if ($isKasir): ?>
      <section id="menu-penjualan" class="menu-page<?= $active === 'penjualan' ? '' : ' hidden' ?>">
        <?php include __DIR__ . '/View/penjualan.php'; ?>
      </section>
      <?php endif; ?>

      <section id="menu-kartustok" class="menu-page<?= $active === 'kartustok' ? '' : ' hidden' ?>">
        <?php include __DIR__ . '/View/kartustok.php'; ?>
      </section>

<?php include __DIR__ . '/View/layout/footer.php'; ?>
