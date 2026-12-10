<?php
/**
 * Modal tambah/ubah per tabel (dibuat dari Model::fields()) + modal konfirmasi hapus.
 * Variabel: $modals = [entity => Model]
 */
$csrf = csrf_token();
?>
<?php foreach ($modals as $key => $model): ?>
<dialog class="modal" id="modal-<?= e($key) ?>" data-entity="<?= e($key) ?>" data-title="<?= e($model->label()) ?>">
  <form method="post" action="action.php" class="modal-card" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="entity" value="<?= e($key) ?>">
    <input type="hidden" name="action" value="create">
    <input type="hidden" name="id" value="">

    <header class="modal-head">
      <h3 class="modal-title">Tambah <?= e($model->label()) ?></h3>
      <button type="button" class="icon-btn" data-close aria-label="Tutup"><?= ikon('x', 18) ?></button>
    </header>

    <div class="modal-body">
      <?php foreach ($model->fields() as $f): ?>
      <div class="field">
        <label for="f-<?= e($key . '-' . $f['name']) ?>"><?= e($f['label']) ?></label>
        <?php $id = 'f-' . $key . '-' . $f['name']; ?>
        <?php if ($f['type'] === 'select'): ?>
          <select id="<?= e($id) ?>" name="<?= e($f['name']) ?>" <?= !empty($f['required']) ? 'required' : '' ?>>
            <?php foreach ($f['options'] as $val => $text): ?>
              <option value="<?= e($val) ?>"><?= e($text) ?></option>
            <?php endforeach; ?>
          </select>
        <?php else: ?>
          <input id="<?= e($id) ?>" name="<?= e($f['name']) ?>"
                 type="<?= e($f['type']) ?>"
                 <?= !empty($f['required']) ? 'required' : '' ?>
                 <?= $f['type'] === 'password' ? 'data-required-create="1" autocomplete="new-password"' : '' ?>
                 <?= ($f['type'] === 'number' && isset($f['min'])) ? 'min="' . e($f['min']) . '"' : '' ?>
                 <?= ($f['type'] === 'number' && isset($f['max'])) ? 'max="' . e($f['max']) . '"' : '' ?>
                 <?= ($f['type'] === 'number' && isset($f['step'])) ? 'step="' . e($f['step']) . '"' : '' ?>
                 <?= ($f['type'] !== 'number' && isset($f['max'])) ? 'maxlength="' . e($f['max']) . '"' : '' ?>>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <footer class="modal-foot">
      <button type="button" class="btn btn-outline" data-close>Batal</button>
      <button type="submit" class="btn btn-dark">Simpan</button>
    </footer>
  </form>
</dialog>
<?php endforeach; ?>

<dialog class="modal modal-sm" id="modal-delete">
  <form method="post" action="action.php" class="modal-card">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="entity" value="">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" value="">

    <header class="modal-head">
      <h3 class="modal-title">Hapus Data</h3>
      <button type="button" class="icon-btn" data-close aria-label="Tutup"><?= ikon('x', 18) ?></button>
    </header>
    <div class="modal-body">
      <p class="confirm-text">Hapus data <strong id="delete-name"></strong>? Tindakan ini tidak dapat dibatalkan.</p>
    </div>
    <footer class="modal-foot">
      <button type="button" class="btn btn-outline" data-close>Batal</button>
      <button type="submit" class="btn btn-danger"><?= ikon('trash', 16) ?>Hapus</button>
    </footer>
  </form>
</dialog>
