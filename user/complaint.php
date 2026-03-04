<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
$error = null;
$success = get_flash('success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($subject === '' || $message === '') {
        $error = 'Subject and message are required.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO complaints (user_id, subject, message) VALUES (?, ?, ?)');
        $stmt->execute([(int) $user['id'], $subject, $message]);
        set_flash('success', 'Complaint submitted successfully.');
        redirect('/logistic_firm/user/complaint.php');
    }
}

$listStmt = $pdo->prepare('SELECT * FROM complaints WHERE user_id = ? ORDER BY id DESC');
$listStmt->execute([(int) $user['id']]);
$complaints = $listStmt->fetchAll();

render_user_portal_start($user, 'complaint', 'Lodge a Complaint');
?>
<?php if ($error): ?><p class="alert error"><?= esc($error) ?></p><?php endif; ?>
<?php if ($success): ?><p class="alert success"><?= esc($success) ?></p><?php endif; ?>

<section class="table-card pad-card">
  <form method="post" class="auth-form">
    <label>Subject<input type="text" name="subject" required /></label>
    <label>Message<textarea name="message" rows="4" required></textarea></label>
    <button class="btn" type="submit">Submit Complaint</button>
  </form>
</section>

<section class="table-card">
  <div class="table-head"><h2>Complaint History</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Subject</th><th>Message</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
      <?php if (!$complaints): ?>
        <tr><td colspan="5">No complaints yet.</td></tr>
      <?php else: foreach ($complaints as $i => $c): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= esc((string) $c['subject']) ?></td>
          <td><?= esc((string) $c['message']) ?></td>
          <td><?= esc((string) $c['status']) ?></td>
          <td><?= esc(substr((string) $c['created_at'], 0, 10)) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php render_user_portal_end(); ?>

