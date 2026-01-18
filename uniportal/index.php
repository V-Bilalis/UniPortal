<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$title = 'Navigation';
$u = current_user();
?>

<!doctype html>
<html lang="el">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?></title>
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

    <h1>Home</h1>

    <div style="display:flex; gap:20px; align-items:flex-start; margin-bottom:20px;">
  
  <img 
    src="mitropolitiko-kollegio-kriti-campus7.jpg" alt="University Campus" style="width:60%; border-radius:12px;">

  <p style="margin:0; line-height:1.5;">
    The University provides high-quality education and fosters academic excellence through innovative 
    teaching, research, and professional development. It is committed to creating an inclusive
     and intellectually stimulating environment that encourages critical thinking, collaboration, 
     and continuous personal growth, preparing students for successful careers and responsible 
     citizenship in a global academic and professional context.
  </p>

</div>

<p style="line-height:1.5;">
  To support academic activities, the University offers an integrated academic management platform 
  where students and teaching staff can securely access courses, submit assignments, and manage 
  academic evaluations, ensuring an efficient and transparent educational process.
</p>

<h1>Our location</h1>
<div style="margin-top:30px;">
  <h2 style="margin-bottom:10px;">Our Location</h2>

  <iframe
    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d543.0406080385414!2d25.133366285524!3d35.341594899847856!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x149a5bc163ecf12d%3A0xe6ebfd2bfc7492e1!2zzpzOt8-Ez4HOv8-Azr_Ou865z4TOuc66z4wgzprOv867zrvOrc6zzrnOvyAtIENhbXB1cyDOl8-BzrHOus67zrXOr86_z4UgzprPgc6uz4TOt8-C!5e0!3m2!1sen!2sgr!4v1768561557568!5m2!1sen!2sgr"
    width="100%"
    height="350"
    style="border:0; border-radius:12px;"
    allowfullscreen
    loading="lazy"
    referrerpolicy="no-referrer-when-downgrade">
  </iframe>
</div>


  </div>
</body>
</html>
