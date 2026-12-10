<?php
class DashboardController
{
    private $user;

    public function __construct($user)
    {
        $this->user = $user;
    }

    public function admin()
    {
        $barang   = new Barang();
        $satuan   = new Satuan();
        $vendor   = new Vendor();
        $margin   = new Margin();
        $pengguna = new Pengguna();
        $role     = new Role();

        $stats = [
            ['label' => 'Total Barang',   'value' => $barang->count(),       'icon' => 'box',      'tone' => 'pink'],
            ['label' => 'Total Vendor',   'value' => $vendor->count(),       'icon' => 'building', 'tone' => 'blend'],
            ['label' => 'Total Pengguna', 'value' => $pengguna->count(),     'icon' => 'users',    'tone' => 'lilac'],
            ['label' => 'Margin Aktif',   'value' => $margin->countActive(), 'icon' => 'percent',  'tone' => 'rose'],
        ];

        $bars = [
            ['Barang',   $barang->count()],
            ['Satuan',   $satuan->count()],
            ['Vendor',   $vendor->count()],
            ['Margin',   $margin->count()],
            ['Pengguna', $pengguna->count()],
            ['Role',     $role->count()],
        ];

        $list = [];
        foreach (array_slice($pengguna->all(), 0, 4) as $row) {
            $list[] = [
                'title' => $row['username'],
                'sub'   => $row['role'] ?? '-',
            ];
        }

        return [
            'title' => 'Dashboard',
            'stats' => $stats,
            'chart' => $this->chart('Ringkasan Data', 'Jumlah data per view', $bars),
            'panel' => [
                'title'  => 'Pengguna',
                'list'   => $list,
                'action' => ['label' => '+ Tambah Pengguna', 'menu' => 'pengguna', 'add' => 'pengguna'],
                'more'   => 'pengguna',
            ],
        ];
    }

    public function staff()
    {
        $barang     = new Barang();
        $pengadaan  = new Pengadaan();
        $penerimaan = new Penerimaan();
        $kartustok  = new KartuStok();

        $stats = [
            ['label' => 'Barang Aktif',        'value' => $barang->countActive(),                'icon' => 'box',       'tone' => 'pink'],
            ['label' => 'Pengadaan Menunggu',  'value' => $pengadaan->count("status = 'P'"),      'icon' => 'clipboard', 'tone' => 'blend'],
            ['label' => 'Penerimaan Hari Ini', 'value' => $penerimaan->count('DATE(created_at) = CURDATE()'), 'icon' => 'inbox', 'tone' => 'lilac'],
        ];

        $bars = [
            ['Barang',      $barang->count()],
            ['Pengadaan',   $pengadaan->count()],
            ['Penerimaan',  $penerimaan->count()],
            ['Kartu Stok',  $kartustok->count()],
        ];

        $list = [];
        foreach (array_slice($pengadaan->all(), 0, 4) as $row) {
            $list[] = [
                'title' => 'Pengadaan #' . $row['idpengadaan'],
                'sub'   => ($row['nama_vendor'] ?: '-') . ' · ' . (STATUS[$row['status']] ?? $row['status']),
            ];
        }

        return [
            'title' => 'Dashboard Staff',
            'stats' => $stats,
            'chart' => $this->chart('Ringkasan Data', 'Jumlah data per view', $bars),
            'panel' => [
                'title'  => 'Pengadaan Terbaru',
                'list'   => $list,
                'action' => ['label' => 'Lihat Pengadaan', 'menu' => 'pengadaan', 'add' => null],
                'more'   => 'pengadaan',
            ],
        ];
    }

    public function kasir()
    {
        $barang    = new Barang();
        $penjualan = new Penjualan();
        $margin    = new Margin();
        $kartustok = new KartuStok();

        $persen = $margin->persenAktif();
        $stats = [
            ['label' => 'Barang Aktif',       'value' => $barang->countActive(), 'icon' => 'box',     'tone' => 'pink'],
            ['label' => 'Margin Berlaku',     'value' => $persen === null ? '-' : number_format($persen, 2) . '%', 'icon' => 'percent', 'tone' => 'blend'],
            ['label' => 'Penjualan Hari Ini', 'value' => $penjualan->countToday(), 'icon' => 'receipt', 'tone' => 'lilac'],
        ];

        $bars = [
            ['Barang',      $barang->count()],
            ['Penjualan',   $penjualan->count()],
            ['Margin',      $margin->count()],
            ['Kartu Stok',  $kartustok->count()],
        ];

        $list = [];
        foreach (array_slice($penjualan->all(), 0, 4) as $row) {
            $list[] = [
                'title' => 'Penjualan #' . $row['idpenjualan'],
                'sub'   => ($row['username'] ?: '-') . ' · ' . rupiah($row['total_nilai']),
            ];
        }

        return [
            'title' => 'Dashboard Kasir',
            'stats' => $stats,
            'chart' => $this->chart('Ringkasan Data', 'Jumlah data per view', $bars),
            'panel' => [
                'title'  => 'Penjualan Terbaru',
                'list'   => $list,
                'action' => ['label' => 'Buat Penjualan', 'menu' => 'penjualan', 'add' => null],
                'more'   => 'penjualan',
            ],
        ];
    }

    private function chart($title, $subtitle, $bars)
    {
        $values  = array_column($bars, 1);
        $maxVal  = $values ? max($values) : 0;
        $axisMax = max(4, (int) (ceil($maxVal / 4) * 4));

        $items = [];
        foreach ($bars as $bar) {
            $value = (int) $bar[1];
            $items[] = [
                'label'  => $bar[0],
                'value'  => $value,
                'height' => $value > 0 ? round($value / $axisMax * 100, 2) : 0,
                'is_max' => $maxVal > 0 && $value === $maxVal,
            ];
        }

        $ticks = [];
        for ($i = 4; $i >= 0; $i--) {
            $ticks[] = (int) round($axisMax * $i / 4);
        }

        return [
            'title'    => $title,
            'subtitle' => $subtitle,
            'total'    => array_sum($values),
            'items'    => $items,
            'ticks'    => $ticks,
        ];
    }
}
