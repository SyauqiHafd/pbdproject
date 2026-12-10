<?php
$displayName = ucfirst($user['username']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Mulish:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
<div class="app">

  <aside class="sidebar">
    <div class="brand">
      <span class="brand-mark">J</span>
      <span class="brand-text"><strong>Jaya Group</strong><small>Pengadaan</small></span>
    </div>

    <nav class="nav">
      <?php foreach ($menus as $group): ?>
        <?php if (!empty($group['heading'])): ?>
          <h6 class="nav-heading"><?= e($group['heading']) ?></h6>
        <?php endif; ?>
        <ul>
          <?php foreach ($group['items'] as $item): ?>
          <li>
            <?php if (!empty($item['children'])): ?>
              <?php $open = in_array($active, array_column($item['children'], 'key'), true); ?>
              <button type="button" class="nav-link nav-parent<?= $open ? ' open' : '' ?>" data-toggle="sub-<?= e($item['key']) ?>" aria-expanded="<?= $open ? 'true' : 'false' ?>">
                <?= ikon($item['icon']) ?><span><?= e($item['label']) ?></span>
                <?= ikon('chevron', 16) ?>
              </button>
              <ul class="sub<?= $open ? '' : ' hidden' ?>" id="sub-<?= e($item['key']) ?>">
                <?php foreach ($item['children'] as $child): ?>
                <li>
                  <a href="?menu=<?= e($child['key']) ?>" data-menu="<?= e($child['key']) ?>"
                     class="nav-link sub-link<?= $child['key'] === $active ? ' active' : '' ?>"><span><?= e($child['label']) ?></span></a>
                </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <a href="?menu=<?= e($item['key']) ?>" data-menu="<?= e($item['key']) ?>"
                 class="nav-link<?= $item['key'] === $active ? ' active' : '' ?>">
                <?= ikon($item['icon']) ?><span><?= e($item['label']) ?></span>
              </a>
            <?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-user">
      <span class="avatar"><?= e(inisial($user['username'])) ?></span>
      <span class="sidebar-user-text">
        <strong><?= e($displayName) ?></strong>
        <small><?= e($user['role_name'] ?: ucfirst($user['role'])) ?></small>
      </span>
    </div>
  </aside>

  <div class="main">
    <header class="topbar">
      <h1 class="welcome">Selamat datang, <?= e($displayName) ?>!</h1>
      <span class="topbar-divider"></span>
      <label class="search">
        <?= ikon('search', 17) ?>
        <input type="text" id="global-search" placeholder="<?= e($searchPlaceholder) ?>" autocomplete="off">
      </label>
      <div class="topbar-right">
        <span class="role-chip"><?= e($roleChip) ?></span>
        <a class="btn btn-dark" href="logout.php"><?= ikon('logout', 16) ?>Logout</a>
      </div>
    </header>

    <main class="content">
