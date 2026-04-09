<?php


require_once __DIR__ . '/includes/auth.php';

ensure_guest($pdo);

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($fullName === '' || $email === '' || $password === '') {
        $error = 'Full name, email, and password are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Password confirmation does not match.';
    } else {
        $existsStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $existsStmt->execute([$email]);

        if ($existsStmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $insertStmt = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, phone, role)
                 VALUES (?, ?, ?, ?, "user")'
            );
            $insertStmt->execute([$fullName, $email, password_hash($password, PASSWORD_DEFAULT), $phone]);

            $userId = (int) $pdo->lastInsertId();
            $airMark = generate_shipping_mark('air', $userId);
            $seaMark = generate_shipping_mark('sea', $userId);

            $markStmt = $pdo->prepare('UPDATE users SET air_mark = ?, sea_mark = ? WHERE id = ?');
            $markStmt->execute([$airMark, $seaMark, $userId]);

            set_flash('success', 'Account created successfully. Please login.');
            redirect('/logistic_firm/login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign Up | Amooksco Logistic</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&family=Outfit:wght@600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/logistic_firm/app.css" />
</head>
<body class="auth-body">
  <main class="auth-wrap">
    <section class="auth-card auth-card-wide">
      <h1>Create Account</h1>
      <p>Create your customer profile and receive shipping marks for Air and Sea.</p>

      <?php if ($error): ?>
        <p class="alert error"><?= esc($error) ?></p>
      <?php endif; ?>

      <form method="post" class="auth-form two-col">
        <label>
          Full Name
          <input type="text" name="full_name" required />
        </label>
        <label>
          Email
          <input type="email" name="email" required />
        </label>
        <label>
          Phone
          <input type="text" name="phone" />
        </label>
        <label>
          Password
          <input type="password" name="password" required />
        </label>
        <label>
          Confirm Password
          <input type="password" name="confirm_password" required />
        </label>
        <div class="full-row">
          <button type="submit" class="btn">Create Account</button>
        </div>
      </form>

      <p class="helper">Already have an account? <a href="/logistic_firm/login.php">Login</a>.</p>
    </section>
  </main>
</body>
</html>


