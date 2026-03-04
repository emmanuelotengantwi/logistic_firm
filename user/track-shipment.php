<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
$trackingCode = trim((string) ($_GET['tracking_code'] ?? ''));
$result = null;

if ($trackingCode !== '') {
    $stmt = $pdo->prepare('SELECT * FROM shipments WHERE user_id = ? AND tracking_code = ? LIMIT 1');
    $stmt->execute([(int) $user['id'], $trackingCode]);
    $result = $stmt->fetch() ?: null;
}

render_user_portal_start($user, 'track', 'Track your Shipment');
?>
<section class="table-card pad-card">
  <form method="get" class="inline-form">
    <label>Tracking Code
      <input type="text" name="tracking_code" value="<?= esc($trackingCode) ?>" placeholder="Enter tracking code" required />
    </label>
    <button class="btn" type="submit">Track</button>
  </form>
</section>

<section class="table-card pad-card">
  <?php if ($trackingCode === ''): ?>
    <p>Enter a tracking code to see shipment status.</p>
  <?php elseif (!$result): ?>
    <p>No shipment found for this tracking code in your account.</p>
  <?php else: ?>
    <h2><?= esc($result['item_name']) ?></h2>
    <p><strong>Status:</strong> <span class="status <?= esc((string) $result['status']) ?>"><?= esc(str_replace('_', ' ', (string) $result['status'])) ?></span></p>
    <p><strong>Mode:</strong> <?= esc(strtoupper($result['shipping_mode'])) ?></p>
    <p><strong>Receive Date:</strong> <?= esc(substr((string) $result['receive_date'], 0, 16)) ?></p>
    <p><strong>ETA:</strong> <?= esc((string) ($result['eta_date'] ?: '-')) ?></p>
    <p><strong>Shipping Fee:</strong> $<?= number_format((float) $result['shipping_fee'], 2) ?></p>
  <?php endif; ?>
</section>
<?php render_user_portal_end(); ?>

