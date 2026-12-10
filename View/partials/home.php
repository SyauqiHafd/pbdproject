<?php
/** Halaman Home. Variabel: $home (dari DashboardController). */
$chart = $home['chart'];
$panel = $home['panel'];
?>
<h1 class="page-title"><?= e($home['title']) ?></h1>

<div class="stats stats-<?= count($home['stats']) ?>">
  <?php foreach ($home['stats'] as $s): ?>
  <div class="stat stat-<?= e($s['tone']) ?>">
    <span class="stat-icon"><?= ikon($s['icon'], 20) ?></span>
    <div>
      <h5><?= e($s['label']) ?></h5>
      <p><?= e($s['value']) ?></p>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="home-grid">
  <section class="panel chart-panel">
    <header class="panel-head">
      <div>
        <h2><?= e($chart['title']) ?></h2>
        <span class="muted"><?= e($chart['subtitle']) ?></span>
      </div>
      <div class="chart-total"><strong><?= (int) $chart['total'] ?></strong> <span class="muted">data (total)</span>
        <?= ikon('activity', 34) ?></div>
    </header>

    <div class="chart">
      <div class="chart-axis">
        <?php foreach ($chart['ticks'] as $t): ?><span><?= $t ?></span><?php endforeach; ?>
      </div>
      <div class="chart-plot">
        <?php foreach ($chart['items'] as $b): ?>
        <div class="chart-col">
          <div class="bar-area">
            <div class="chart-bar<?= $b['is_max'] ? ' is-max' : '' ?>" style="height: <?= $b['height'] ?>%">
              <span class="bubble"><?= $b['value'] > 0 ? (int) $b['value'] : '-' ?></span>
            </div>
          </div>
          <label class="<?= $b['is_max'] ? 'is-max' : '' ?>"><?= e($b['label']) ?></label>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="panel side-panel">
    <header class="panel-head">
      <h2><?= e($panel['title']) ?></h2>
      <a href="?menu=<?= e($panel['more']) ?>" data-menu="<?= e($panel['more']) ?>" class="muted-link">Lihat semua</a>
    </header>
    <ul class="people">
      <?php foreach ($panel['list'] as $p): ?>
      <li>
        <span class="avatar avatar-soft"><?= e(inisial($p['title'])) ?></span>
        <div><strong><?= e($p['title']) ?></strong><small><?= e($p['sub']) ?></small></div>
      </li>
      <?php endforeach; ?>
      <?php if (!$panel['list']): ?><li class="muted">Belum ada data.</li><?php endif; ?>
    </ul>
    <?php if (!empty($panel['action']['add'])): ?>
      <button type="button" class="btn btn-outline btn-block" data-add="<?= e($panel['action']['add']) ?>" data-menu="<?= e($panel['action']['menu']) ?>">
        <?= e($panel['action']['label']) ?></button>
    <?php else: ?>
      <a href="?menu=<?= e($panel['action']['menu']) ?>" data-menu="<?= e($panel['action']['menu']) ?>" class="btn btn-outline btn-block">
        <?= e($panel['action']['label']) ?></a>
    <?php endif; ?>
  </section>
</div>
