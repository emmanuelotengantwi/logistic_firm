<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
$statusFilter = (string) ($_GET['status'] ?? 'all');
$allowed = ['all', 'received', 'in_transit', 'completed'];
if (!in_array($statusFilter, $allowed, true)) {
    $statusFilter = 'all';
}

if ($statusFilter === 'all') {
    $stmt = $pdo->prepare('SELECT * FROM shipments WHERE user_id = ? ORDER BY datetime(receive_date) DESC, id DESC');
    $stmt->execute([(int) $user['id']]);
} else {
    $stmt = $pdo->prepare('SELECT * FROM shipments WHERE user_id = ? AND status = ? ORDER BY datetime(receive_date) DESC, id DESC');
    $stmt->execute([(int) $user['id'], $statusFilter]);
}
$shipments = $stmt->fetchAll();

render_user_portal_start($user, 'shipments', 'My Shipment');
?>
<section class="table-card pad-card">
  <form method="get" class="inline-form">
    <label>Status
      <select name="status">
        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
        <option value="received" <?= $statusFilter === 'received' ? 'selected' : '' ?>>Received</option>
        <option value="in_transit" <?= $statusFilter === 'in_transit' ? 'selected' : '' ?>>In Transit</option>
        <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
      </select>
    </label>
    <button class="btn" type="submit">Filter</button>
  </form>
</section>

<section class="table-card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th><th>Item</th><th>Tracking #</th><th>Mode</th><th>CTN</th><th>CBM</th><th>KG</th><th>ETA</th><th>Status</th><th>Fee</th><th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$shipments): ?>
          <tr><td colspan="11">No shipment found for this filter.</td></tr>
        <?php else: foreach ($shipments as $i => $s): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= esc($s['item_name']) ?></td>
            <td><?= esc($s['tracking_code']) ?></td>
            <td><?= esc(strtoupper($s['shipping_mode'])) ?></td>
            <td><?= (int) $s['ctn'] ?></td>
            <td><?= number_format((float) $s['cbm'], 4) ?></td>
            <td><?= number_format((float) $s['weight_kg'], 2) ?></td>
            <td><?= esc((string) ($s['eta_date'] ?: '-')) ?></td>
            <td><span class="status <?= esc((string) $s['status']) ?>"><?= esc(str_replace('_', ' ', (string) $s['status'])) ?></span></td>
            <td>$<?= number_format((float) $s['shipping_fee'], 2) ?></td>
            <td>
              <button
                type="button"
                class="btn btn-xs"
                onclick="printReceipt(this)"
                data-item="<?= esc((string) $s['item_name']) ?>"
                data-tracking="<?= esc((string) $s['tracking_code']) ?>"
                data-mode="<?= esc(strtoupper((string) $s['shipping_mode'])) ?>"
                data-ctn="<?= (int) $s['ctn'] ?>"
                data-cbm="<?= number_format((float) $s['cbm'], 4, '.', '') ?>"
                data-kg="<?= number_format((float) $s['weight_kg'], 2, '.', '') ?>"
                data-receive="<?= esc(substr((string) $s['receive_date'], 0, 10)) ?>"
                data-eta="<?= esc((string) ($s['eta_date'] ?: '-')) ?>"
                data-status="<?= esc(str_replace('_', ' ', (string) $s['status'])) ?>"
                data-fee="<?= number_format((float) $s['shipping_fee'], 2, '.', '') ?>"
              >
                Print Receipt
              </button>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
<script>
function printReceipt(button) {
  const d = button.dataset;
  const printWindow = window.open('', '_blank');
  if (!printWindow) return;
  const now = new Date().toLocaleString();
  printWindow.document.write(`
    <html>
      <head>
        <title>Shipment Receipt</title>
        <style>
          body { font-family: Arial, sans-serif; padding: 24px; color: #1b1b1b; }
          h1 { margin: 0 0 8px; font-size: 22px; }
          p { margin: 0 0 14px; color: #444; }
          table { width: 100%; border-collapse: collapse; }
          th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
          th { width: 220px; background: #f4f4f4; }
        </style>
      </head>
      <body>
        <h1>Amooksco Logistic - Shipment Receipt</h1>
        <p>Printed: ${now}</p>
        <table>
          <tr><th>Item</th><td>${d.item}</td></tr>
          <tr><th>Tracking #</th><td>${d.tracking}</td></tr>
          <tr><th>Mode</th><td>${d.mode}</td></tr>
          <tr><th>CTN</th><td>${d.ctn}</td></tr>
          <tr><th>CBM</th><td>${d.cbm}</td></tr>
          <tr><th>Weight (KG)</th><td>${d.kg}</td></tr>
          <tr><th>Receive Date</th><td>${d.receive}</td></tr>
          <tr><th>ETA</th><td>${d.eta}</td></tr>
          <tr><th>Status</th><td>${d.status}</td></tr>
          <tr><th>Shipping Fee</th><td>$${d.fee}</td></tr>
        </table>
      </body>
    </html>
  `);
  printWindow.document.close();
  printWindow.focus();
  printWindow.print();
}
</script>
<?php render_user_portal_end(); ?>

