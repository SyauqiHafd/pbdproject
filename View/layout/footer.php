    </main>
  </div>
</div>

<?php
if (!empty($modals)) {
    include __DIR__ . '/../partials/modals.php';
}
if (!empty($transaksiModals)) {
    include __DIR__ . '/../partials/transaksi_modals.php';
}
?>

<?php $flashes = ambil_pesan(); ?>
<?php if ($flashes): ?>
<div class="toasts">
  <?php foreach ($flashes as $f): ?>
    <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<script src="assets/js/app.js"></script>
</body>
</html>
