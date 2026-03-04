<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
$counts = get_user_counts($pdo, (int) $user['id']);

$recentStmt = $pdo->prepare(
    'SELECT * FROM shipments
     WHERE user_id = ?
     ORDER BY datetime(receive_date) DESC, id DESC
     LIMIT 10'
);
$recentStmt->execute([(int) $user['id']]);
$shipments = $recentStmt->fetchAll();

render_user_portal_start($user, 'dashboard', 'My Dashboard');
?>
<div class="welcome-box">
  <h2>Hi <?= esc($user['full_name']) ?>, your shipping marks are <?= esc((string) $user['air_mark']) ?> (Air) and <?= esc((string) $user['sea_mark']) ?> (Sea)</h2>
</div>

<div class="stat-grid">
  <article class="stat-card light">
    <h2>Total Shipments</h2>
    <p><?= (int) $counts['total'] ?></p>
  </article>
  <article class="stat-card amber">
    <h2>Goods in Transit</h2>
    <p><?= (int) $counts['in_transit'] ?></p>
  </article>
  <article class="stat-card navy">
    <h2>Completed Shipments</h2>
    <p><?= (int) $counts['completed'] ?></p>
  </article>
</div>

<section class="table-card">
  <div class="table-head">
    <div class="table-head-row">
      <h2>Recent Shipment</h2>
      <button type="button" class="btn no-print" onclick="printRecentShipment()">Print Recent Shipment</button>
    </div>
  </div>
  <div class="table-wrap">
    <table id="recentShipmentTable">
      <thead>
        <tr>
          <th>#</th>
          <th>Item</th>
          <th>Tracking #</th>
          <th>Mode</th>
          <th>CTN</th>
          <th>CBM</th>
          <th>Weight (KG)</th>
          <th>Receive Date</th>
          <th>ETA</th>
          <th>Status</th>
          <th>Fee</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$shipments): ?>
          <tr><td colspan="12">No shipments yet.</td></tr>
        <?php else: ?>
          <?php foreach ($shipments as $index => $shipment): ?>
            <tr>
              <td><?= $index + 1 ?></td>
              <td><?= esc($shipment['item_name']) ?></td>
              <td><?= esc($shipment['tracking_code']) ?></td>
              <td><?= esc(strtoupper($shipment['shipping_mode'])) ?></td>
              <td><?= (int) $shipment['ctn'] ?></td>
              <td><?= number_format((float) $shipment['cbm'], 4) ?></td>
              <td><?= number_format((float) $shipment['weight_kg'], 2) ?></td>
              <td><?= esc(substr((string) $shipment['receive_date'], 0, 10)) ?></td>
              <td><?= esc((string) ($shipment['eta_date'] ?: '-')) ?></td>
              <td><span class="status <?= esc((string) $shipment['status']) ?>"><?= esc(str_replace('_', ' ', (string) $shipment['status'])) ?></span></td>
              <td>$<?= number_format((float) $shipment['shipping_fee'], 2) ?></td>
              <td>
                <button
                  type="button"
                  class="btn btn-xs"
                  onclick="printReceipt(this)"
                  data-item="<?= esc((string) $shipment['item_name']) ?>"
                  data-tracking="<?= esc((string) $shipment['tracking_code']) ?>"
                  data-mode="<?= esc(strtoupper((string) $shipment['shipping_mode'])) ?>"
                  data-ctn="<?= (int) $shipment['ctn'] ?>"
                  data-cbm="<?= number_format((float) $shipment['cbm'], 4, '.', '') ?>"
                  data-kg="<?= number_format((float) $shipment['weight_kg'], 2, '.', '') ?>"
                  data-receive="<?= esc(substr((string) $shipment['receive_date'], 0, 10)) ?>"
                  data-eta="<?= esc((string) ($shipment['eta_date'] ?: '-')) ?>"
                  data-status="<?= esc(str_replace('_', ' ', (string) $shipment['status'])) ?>"
                  data-fee="<?= number_format((float) $shipment['shipping_fee'], 2, '.', '') ?>"
                >
                  Print Receipt
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<script>
function printRecentShipment() {
  const table = document.getElementById('recentShipmentTable');
  if (!table) return;

  const printWindow = window.open('', '_blank');
  if (!printWindow) return;

  const now = new Date().toLocaleString();
  printWindow.document.write(`
    <html>
      <head>
        <title>Recent Shipment</title>
        <style>
          body { font-family: Arial, sans-serif; padding: 20px; }
          h1 { margin: 0 0 8px; font-size: 20px; }
          p { margin: 0 0 14px; color: #444; }
          table { width: 100%; border-collapse: collapse; }
          th, td { border: 1px solid #ccc; padding: 8px; text-align: left; font-size: 12px; }
          th { background: #f2f2f2; }
        </style>
      </head>
      <body>
        <h1>NAKS LOGISTICS - Recent Shipment</h1>
        <p>Printed: ${now}</p>
        ${table.outerHTML}
      </body>
    </html>
  `);
  printWindow.document.close();
  printWindow.focus();
  printWindow.print();
}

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
        <h1>NAKS LOGISTICS - Shipment Receipt</h1>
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

