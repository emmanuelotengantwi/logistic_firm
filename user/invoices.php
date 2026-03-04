<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
$stmt = $pdo->prepare('SELECT id, item_name, tracking_code, shipping_fee, status, receive_date FROM shipments WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([(int) $user['id']]);
$invoices = $stmt->fetchAll();

render_user_portal_start($user, 'invoices', 'My Invoices');
?>
<section class="table-card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Invoice No.</th><th>Item</th><th>Tracking</th><th>Amount</th><th>Invoice Date</th><th>Payment Status</th></tr></thead>
      <tbody>
      <?php if (!$invoices): ?>
        <tr><td colspan="6">No invoices available.</td></tr>
      <?php else: foreach ($invoices as $row): ?>
        <tr>
          <td>INV-<?= date('Y') ?>-<?= str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT) ?></td>
          <td><?= esc($row['item_name']) ?></td>
          <td><?= esc($row['tracking_code']) ?></td>
          <td>$<?= number_format((float) $row['shipping_fee'], 2) ?></td>
          <td><?= esc(substr((string) $row['receive_date'], 0, 10)) ?></td>
          <td><?= $row['status'] === 'completed' ? 'Paid' : 'Pending' ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php render_user_portal_end(); ?>

