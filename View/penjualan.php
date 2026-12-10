<?php
$data  = $penjualan->all();
$lines = $penjualan->detailMap();
$siap  = Model::transaksiSiap();
$bolehJual = in_array($user['role'], ['admin', 'kasir'], true) && $siap;
?>
<?php include __DIR__ . '/partials/db_belum_siap.php'; ?>
<div class="page-head">
  <div class="page-head-title"><h1>Penjualan</h1><span class="badge"><?= count($data) ?> data</span></div>
  <?php if ($bolehJual): ?>
  <button type="button" class="btn btn-dark" data-open-form="modal-penjualan"><?= ikon('plus', 16) ?>Buat Penjualan</button>
  <?php endif; ?>
</div>
<div class="tbl-wrap">
  <table class="tbl">
    <thead>
      <tr>
        <th>No.</th><th>Tanggal</th><th>Kasir</th><th class="num">Margin</th>
        <th class="num">Subtotal</th><th class="num">PPN</th><th class="num">Total</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($data as $row): ?>
      <?php
        $detail = detail_attr(
            'Penjualan #' . $row['idpenjualan'],
            $row['tanggal'] . ', kasir ' . $row['username'],
            $lines[$row['idpenjualan']] ?? [],
            [['Subtotal', label_rupiah($row['subtotal_nilai'])], ['PPN', label_rupiah($row['ppn'])], ['Total', label_rupiah($row['total_nilai'])]]
        );
      ?>
      <tr>
        <td><?= e($row['idpenjualan']) ?></td>
        <td><?= e($row['tanggal']) ?></td>
        <td><?= label_dash($row['username']) ?></td>
        <td class="num"><?= $row['persen'] === null ? '-' : number_format((float) $row['persen'], 2) . '%' ?></td>
        <td class="num"><?= label_angka($row['subtotal_nilai']) ?></td>
        <td class="num"><?= label_angka($row['ppn']) ?></td>
        <td class="num"><?= label_angka($row['total_nilai']) ?></td>
        <td class="actions"><button type="button" class="link-btn" data-detail="<?= $detail ?>">Detail</button></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$data): ?><tr class="empty"><td colspan="8">Belum ada penjualan. Klik “Buat Penjualan” untuk mencatat penjualan pertama.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
