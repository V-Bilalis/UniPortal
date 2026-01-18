<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/dbrepo.php';

$title = 'Login';
$u = current_user();


if (current_user()) {
  redirect('dashboard.php');
}

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email    = trim((string)($_POST['email'] ?? ''));
  $password = (string)($_POST['password'] ?? '');

  if ($email === '' || $password === '') {
    $err = 'Please fill in email and password.';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $err = 'Invalid email.';
  } else {
    $user = user_find_by_email($email);
    if (!$user || !password_verify($password, $user['password_hash'])) {
      $err = 'Invalid credentials.';
    } else {
      $_SESSION['user_id']  = (int)$user['id'];
      $_SESSION['username'] = (string)$user['username'];
      $_SESSION['role_id']  = (int)$user['role_id'];

      redirect('dashboard.php');
    }
  }
}
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <div class="container">

  <nav>
      <div><b><?= h(APP_NAME) ?></b></div>
      <div class="links">
        <a href="index.php">Home</a>
        <?php if ($u): ?>
          <a href="dashboard.php">Dashboard</a>
          <form method="post" action="logout.php" style="display:inline;margin:0">
            <button class="danger" type="submit">Logout</button>
          </form>
        <?php else: ?>
          <a href="login.php">Login</a>
          <a href="register.php">Register</a>
        <?php endif; ?>
      </div>
    </nav>

    <h1>Login</h1>

    <?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>

    <form method="post">
      <label>Email</label>
      <input type="email" name="email" required>

      <label>Password</label>
      <input type="password" name="password" required>

      <button type="submit" style="margin-top:12px">Login</button>
    </form>
  </div>
</body>
</html>
