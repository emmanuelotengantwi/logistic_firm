<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
$error = null;
$success = get_flash('success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float) ($_POST['amount'] ?? 0);
    $method = trim((string) ($_POST['payment_method'] ?? ''));

    if ($amount <= 0 || $method === '') {
        $error = 'Enter valid amount and payment method.';
    } else {
        $reference = 'TOPUP-' . date('YmdHis') . '-' . random_int(100, 999);
        $stmt = $pdo->prepare('INSERT INTO wallet_topups (user_id, amount, payment_method, reference, status) VALUES (?, ?, ?, ?, "approved")');
        $stmt->execute([(int) $user['id'], $amount, $method, $reference]);
        set_flash('success', 'Wallet top-up recorded successfully.');
        redirect('/logistic_firm/user/wallet.php');
    }
}

$topupStmt = $pdo->prepare('SELECT * FROM wallet_topups WHERE user_id = ? ORDER BY id DESC LIMIT 10');
$topupStmt->execute([(int) $user['id']]);
$topups = $topupStmt->fetchAll();

$shipmentStmt = $pdo->prepare('SELECT SUM(shipping_fee) AS total_fee FROM shipments WHERE user_id = ? AND status = "completed"');
$shipmentStmt->execute([(int) $user['id']]);
$paidShipments = (float) (($shipmentStmt->fetch()['total_fee'] ?? 0) ?: 0);

$topupTotal = 0.0;
foreach ($topups as $topup) {
    $topupTotal += (float) $topup['amount'];
}
$walletBalance = $topupTotal - $paidShipments;

render_user_portal_start($user, 'wallet', 'My Wallet');
?>
<?php if ($error): ?><p class="alert error"><?= esc($error) ?></p><?php endif; ?>
<?php if ($success): ?><p class="alert success"><?= esc($success) ?></p><?php endif; ?>

<div class="stat-grid">
  <article class="stat-card light"><h2>Wallet Balance</h2><p>$<?= number_format($walletBalance, 2) ?></p></article>
  <article class="stat-card amber"><h2>Total Top-Up</h2><p>$<?= number_format($topupTotal, 2) ?></p></article>
  <article class="stat-card navy"><h2>Completed Charges</h2><p>$<?= number_format($paidShipments, 2) ?></p></article>
</div>

<section class="table-card pad-card">
  <h2>Top Up Wallet</h2>
  <form method="post" class="inline-form">
    <label>Amount (USD)
      <input type="number" name="amount" min="1" step="0.01" required />
    </label>
    <label>Payment Method
      <select name="payment_method" required>
        <option value="">Select</option>
        <option value="Card">Card</option>
        <option value="Bank Transfer">Bank Transfer</option>
        <option value="Mobile Money">Mobile Money</option>
      </select>
    </label>
    <button class="btn" type="submit">Add Funds</button>
  </form>
</section>

<section class="table-card">
  <div class="table-head"><h2>Recent Top-Ups</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Reference</th><th>Method</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
      <?php if (!$topups): ?>
        <tr><td colspan="6">No wallet top-up yet.</td></tr>
      <?php else: foreach ($topups as $i => $topup): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= esc((string) $topup['reference']) ?></td>
          <td><?= esc((string) $topup['payment_method']) ?></td>
          <td>$<?= number_format((float) $topup['amount'], 2) ?></td>
          <td><?= esc((string) $topup['status']) ?></td>
          <td><?= esc(substr((string) $topup['created_at'], 0, 10)) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php render_user_portal_end(); ?>

