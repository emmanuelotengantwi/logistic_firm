<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
$stmt = $pdo->prepare('SELECT item_name, tracking_code, status, shipping_fee, receive_date FROM shipments WHERE user_id = ? ORDER BY datetime(receive_date) DESC, id DESC');
$stmt->execute([(int) $user['id']]);
$rows = $stmt->fetchAll();

$total = 0.0;
$paid = 0.0;
foreach ($rows as $row) {
    $fee = (float) $row['shipping_fee'];
    $total += $fee;
    if ($row['status'] === 'completed') {
        $paid += $fee;
    }
}
$outstanding = max(0, $total - $paid);

render_user_portal_start($user, 'payments', 'My Payments');
?>
<div class="stat-grid">
  <article class="stat-card light"><h2>Total Charges</h2><p>$<?= number_format($total, 2) ?></p></article>
  <article class="stat-card amber"><h2>Paid (Completed)</h2><p>$<?= number_format($paid, 2) ?></p></article>
  <article class="stat-card navy"><h2>Outstanding</h2><p>$<?= number_format($outstanding, 2) ?></p></article>
</div>

<section class="table-card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Item</th><th>Tracking</th><th>Status</th><th>Amount</th><th>Date</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="6">No payment records yet.</td></tr>
      <?php else: foreach ($rows as $i => $row): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= esc($row['item_name']) ?></td>
          <td><?= esc($row['tracking_code']) ?></td>
          <td><span class="status <?= esc((string) $row['status']) ?>"><?= esc(str_replace('_', ' ', (string) $row['status'])) ?></span></td>
          <td>$<?= number_format((float) $row['shipping_fee'], 2) ?></td>
          <td><?= esc(substr((string) $row['receive_date'], 0, 10)) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php render_user_portal_end(); ?>

