<?php
require_once 'bootstrap.php';

if (isset($_SESSION['user'])) {
    pindah($_SESSION['user']['home']);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $error = (new AuthController())->login($_POST['username'] ?? '', $_POST['password'] ?? '');
    if ($error == '') {
        pindah($_SESSION['user']['home']);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Log In</title>
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="login-body">
  <div class="login-card">
    <div class="login-brand"><span class="brand-mark">J</span></div>
    <div class="login-head">
      <h3>PT. Jaya Group Pengadaan</h3>
      <p>Login to continue</p>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="login.php">
      <div class="field">
        <label>Username</label>
        <input type="text" name="username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" required>
      </div>
      <button type="submit" class="btn btn-dark btn-block">Log In</button>
    </form>
  </div>
</body>
</html>
