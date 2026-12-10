<?php
$siap        = Model::transaksiSiap();
$bolehProses = in_array($user['role'], ['admin', 'staff'], true) && $siap;
$menunggu = $riwayat = $detailTerima = [];
$galatMuat = '';

// Jangan membaca data penerimaan bila database belum siap, dan jangan biarkan
// error query memutus seluruh halaman (menu lain dan script ikut hilang).
if ($siap) {
    try {
        $menunggu     = $penerimaan->menunggu();
        $riwayat      = $penerimaan->all();
        $detailTerima = $penerimaan->detailMap();
    } catch (Throwable $e) {
        $menunggu = $riwayat = $detailTerima = [];
        $galatMuat = potong($e->getMessage(), 200);
    }
}
?>
<?php include __DIR__ . '/partials/db_belum_siap.php'; ?>
<?php if ($galatMuat !== ''): ?>
<p class="alert alert-error">Data penerimaan gagal dimuat: <?= e($galatMuat) ?>. Pastikan <code>database/update_penerimaan_jumlah.sql</code> sudah dijalankan.</p>
<?php endif; ?>
<div class="page-head">
  <div class="page-head-title"><h1>Penerimaan</h1><span class="badge"><?= count($menunggu) ?> menunggu</span></div>
</div>

<h2 class="section-title">Menunggu diterima</h2>
<div class="tbl-wrap">
  <table class="tbl">
    <thead>
      <tr><th>Pengadaan</th><th>Tanggal</th><th>Vendor</th><th>Dibuat oleh</th><th class="num">Diterima</th><th class="num">Total</th><th>Aksi</th></tr>
    </thead>
    <tbody>
      <?php foreach ($menunggu as $row): ?>
      <?php
        $detail = detail_attr(
            'Pengadaan #' . $row['idpengadaan'],
            $row['nama_vendor'] . ', ' . $row['tanggal'],
            $row['lines'],
            [['Subtotal', label_rupiah($row['subtotal_nilai'])], ['PPN', label_rupiah($row['ppn'])], ['Total', label_rupiah($row['total_nilai'])]]
        );
      ?>
      <tr>
        <td>#<?= e($row['idpengadaan']) ?></td>
        <td><?= e($row['tanggal']) ?></td>
        <td><?= label_dash($row['nama_vendor']) ?></td>
        <td><?= label_dash($row['username']) ?></td>
        <td class="num"><?= label_angka($row['unit_sudah']) ?> / <?= label_angka($row['unit_pesan']) ?></td>
        <td class="num"><?= label_angka($row['total_nilai']) ?></td>
        <td class="actions">
          <button type="button" class="link-btn" data-detail="<?= $detail ?>">Detail</button>
          <?php if ($bolehProses): ?>
            <?php
              $formTerima = json_attr([
                  'id'    => (int) $row['idpengadaan'],
                  'sub'   => $row['nama_vendor'] . ', ' . $row['tanggal'],
                  'lines' => $row['sisa_lines'],
              ]);
            ?>
            <button type="button" class="link-btn" data-terima="<?= $formTerima ?>">Terima</button>
            <button type="button" class="link-btn link-danger" data-proses="batal" data-id="<?= e($row['idpengadaan']) ?>" data-sudah="<?= e($row['unit_sudah']) ?>" data-sisa="<?= e($row['unit_pesan'] - $row['unit_sudah']) ?>">Batalkan</button>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$menunggu): ?><tr class="empty"><td colspan="7">Tidak ada pengadaan yang menunggu diterima.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<h2 class="section-title">Riwayat penerimaan</h2>
<div class="tbl-wrap">
  <table class="tbl">
    <thead>
      <tr><th>ID</th><th>Tanggal</th><th>Pengadaan</th><th>Vendor</th><th>Diproses oleh</th><th class="num">Unit</th><th class="num">Nilai diterima</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
      <?php foreach ($riwayat as $row): ?>
      <?php
        $detailRiwayat = detail_attr(
            'Penerimaan #' . $row['idpenerimaan'],
            'Pengadaan #' . $row['idpengadaan'] . ', ' . $row['nama_vendor'] . ', ' . $row['tanggal'],
            $detailTerima[$row['idpenerimaan']] ?? [],
            [
                ['Total dipesan (pengadaan)', label_angka($row['unit_pesan']) . ' unit'],
                ['Diterima pada penerimaan ini', label_angka($row['unit_terima']) . ' unit'],
                ['Nilai diterima (sebelum PPN)', label_rupiah($row['nilai_terima'])],
            ]
        );
      ?>
      <tr>
        <td><?= e($row['idpenerimaan']) ?></td>
        <td><?= e($row['tanggal']) ?></td>
        <td>#<?= e($row['idpengadaan']) ?></td>
        <td><?= label_dash($row['nama_vendor']) ?></td>
        <td><?= label_dash($row['username']) ?></td>
        <td class="num"><?= label_angka($row['unit_terima']) ?></td>
        <td class="num"><?= label_angka($row['nilai_terima']) ?></td>
        <td><?= label_status_transaksi($row['status']) ?></td>
        <td class="actions"><button type="button" class="link-btn" data-detail="<?= $detailRiwayat ?>">Detail</button></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$riwayat): ?><tr class="empty"><td colspan="9">Belum ada penerimaan.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
