<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
$stmt = $pdo->prepare('SELECT item_name, supplier_name, tracking_code, ctn, shipping_mode, receive_date FROM shipments WHERE user_id = ? ORDER BY datetime(receive_date) DESC, id DESC');
$stmt->execute([(int) $user['id']]);
$items = $stmt->fetchAll();

render_user_portal_start($user, 'packing', 'My Packing List');
?>
<section class="table-card">
  <div class="table-head"><h2>Packing Items Logged by Warehouse</h2></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Item</th><th>Supplier</th><th>Tracking #</th><th>CTN</th><th>Mode</th><th>Received</th></tr>
      </thead>
      <tbody>
      <?php if (!$items): ?>
        <tr><td colspan="7">No packing records yet.</td></tr>
      <?php else: foreach ($items as $i => $item): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= esc($item['item_name']) ?></td>
          <td><?= esc((string) ($item['supplier_name'] ?: '-')) ?></td>
          <td><?= esc($item['tracking_code']) ?></td>
          <td><?= (int) $item['ctn'] ?></td>
          <td><?= esc(strtoupper($item['shipping_mode'])) ?></td>
          <td><?= esc(substr((string) $item['receive_date'], 0, 16)) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php render_user_portal_end(); ?>

