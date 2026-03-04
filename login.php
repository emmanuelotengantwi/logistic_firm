<?php


require_once __DIR__ . '/includes/auth.php';

ensure_guest($pdo);

$error = null;
$flashError = get_flash('error');
$flashSuccess = get_flash('success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid login credentials.';
        } else {
            login_user($user);
            redirect(user_dashboard_path($user));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login | NAKS LOGISTICS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/logistic_firm/app.css" />
</head>
<body class="auth-body">
  <main class="auth-wrap">
    <section class="auth-card">
      <h1>Login</h1>
      <p>Access your shipping dashboard.</p>

      <?php if ($flashError): ?>
        <p class="alert error"><?= esc($flashError) ?></p>
      <?php endif; ?>

      <?php if ($flashSuccess): ?>
        <p class="alert success"><?= esc($flashSuccess) ?></p>
      <?php endif; ?>

      <?php if ($error): ?>
        <p class="alert error"><?= esc($error) ?></p>
      <?php endif; ?>

      <form method="post" class="auth-form">
        <label>
          Email
          <input type="email" name="email" required />
        </label>
        <label>
          Password
          <input type="password" name="password" required />
        </label>
        <button type="submit" class="btn">Login</button>
      </form>

      <p class="helper">No account yet? <a href="/logistic_firm/signup.php">Create one</a>.</p>
      <p class="helper"><a href="/logistic_firm/index.php">Back to website</a></p>
      <p class="helper">Admin login: <strong>admin@NAKS.com</strong> / <strong>Admin@123</strong></p>
    </section>
  </main>
</body>
</html>


