<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/dbrepo.php';

$title = 'Register'; 
$u = current_user();


if (current_user()) {
  redirect('dashboard.php');
}

$err = '';
$ok  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim((string)($_POST['username'] ?? ''));
  $email    = trim((string)($_POST['email'] ?? ''));
  $password = (string)($_POST['password'] ?? '');
  $role     = (string)($_POST['role'] ?? '');
  $code     = trim((string)($_POST['code'] ?? ''));

  if ($username === '' || $email === '' || $password === '' || $role === '' || $code === '') {
    $err = 'Please fill in all fields.';
  } elseif ($username_err = validate_username($username)) {
    $err = $username_err;
  } elseif ($email_err = validate_email($email)) {
    $err = $email_err;
  } elseif ($password_err = validate_password($password)) {
    $err = $password_err;
  } elseif (!in_array($role, ['student','teacher'], true)) {
    $err = 'Invalid role.';
  } else {
    $expected = ($role === 'student') ? STUDENT_CODE : TEACHER_CODE;
    if ($code !== $expected) {
      $err = 'Invalid security code for selected role.';
    } else {
      $existing = user_find_by_email($email);
      if ($existing) {
        $err = 'Email already exists.';
      } else {
        $role_id = ($role === 'teacher') ? 2 : 1;
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $user_id = user_create($username, $email, $hash, $role_id);

        $_SESSION['user_id']  = $user_id;
        $_SESSION['username'] = $username;
        $_SESSION['role_id']  = $role_id;

        redirect('dashboard.php');
      }
    }
  }
}
?>
<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register</title>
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
    
    <h1>Register</h1>

    <?php if ($err): ?><div class="alert error"><?= h($err) ?></div><?php endif; ?>

    <form method="post">
      <label>Username</label>
      <input name="username" required>

      <label>Email</label>
      <input type="email" name="email" required>

      <label>Password</label>
      <input type="password" name="password" required>

      <label>Role</label>
      <select name="role" required>
        <option value="">-- choose --</option>
        <option value="student">Student</option>
        <option value="teacher">Teacher</option>
      </select>

      <label>Security code</label>
      <input name="code" required>

      <button type="submit" style="margin-top:12px">Register</button>
    </form>
  </div>
</body>
</html>
