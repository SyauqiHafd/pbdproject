<?php if (!Model::transaksiSiap()): ?>
<p class="alert alert-error">Function, stored procedure, dan trigger transaksi belum terpasang di database. Impor
  <code>database/proyek_uts.sql</code> ke database <code>proyek_uts</code>.</p>
<?php endif; ?>
