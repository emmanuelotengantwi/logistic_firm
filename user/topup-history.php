<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
$stmt = $pdo->prepare('SELECT * FROM wallet_topups WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([(int) $user['id']]);
$topups = $stmt->fetchAll();

render_user_portal_start($user, 'topup-history', 'Top-Up history');
?>
<section class="table-card">
  <div class="table-head"><h2>Wallet Top-Up History</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Reference</th><th>Method</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
      <?php if (!$topups): ?>
        <tr><td colspan="6">No top-up history available.</td></tr>
      <?php else: foreach ($topups as $i => $t): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= esc((string) $t['reference']) ?></td>
          <td><?= esc((string) $t['payment_method']) ?></td>
          <td>$<?= number_format((float) $t['amount'], 2) ?></td>
          <td><?= esc((string) $t['status']) ?></td>
          <td><?= esc(substr((string) $t['created_at'], 0, 16)) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php render_user_portal_end(); ?>

