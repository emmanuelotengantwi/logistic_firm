<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
$error = null;
$success = get_flash('success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickupAddress = trim((string) ($_POST['pickup_address'] ?? ''));
    $pickupDate = trim((string) ($_POST['pickup_date'] ?? ''));
    $itemDescription = trim((string) ($_POST['item_description'] ?? ''));

    if ($pickupAddress === '' || $pickupDate === '' || $itemDescription === '') {
        $error = 'All pickup request fields are required.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO pickups (user_id, pickup_address, pickup_date, item_description) VALUES (?, ?, ?, ?)');
        $stmt->execute([(int) $user['id'], $pickupAddress, $pickupDate, $itemDescription]);
        set_flash('success', 'Pickup request submitted.');
        redirect('/logistic_firm/user/pickups.php');
    }
}

$listStmt = $pdo->prepare('SELECT * FROM pickups WHERE user_id = ? ORDER BY id DESC');
$listStmt->execute([(int) $user['id']]);
$pickups = $listStmt->fetchAll();

render_user_portal_start($user, 'pickups', 'Pick-ups');
?>
<?php if ($error): ?><p class="alert error"><?= esc($error) ?></p><?php endif; ?>
<?php if ($success): ?><p class="alert success"><?= esc($success) ?></p><?php endif; ?>

<section class="table-card pad-card">
  <h2>Request Pickup</h2>
  <form method="post" class="auth-form">
    <label>Pickup Address<input type="text" name="pickup_address" required /></label>
    <label>Pickup Date<input type="datetime-local" name="pickup_date" required /></label>
    <label>Item Description<textarea name="item_description" rows="3" required></textarea></label>
    <button class="btn" type="submit">Submit Pickup</button>
  </form>
</section>

<section class="table-card">
  <div class="table-head"><h2>Pickup History</h2></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Address</th><th>Date</th><th>Item</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (!$pickups): ?>
        <tr><td colspan="5">No pickup requests yet.</td></tr>
      <?php else: foreach ($pickups as $i => $p): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= esc((string) $p['pickup_address']) ?></td>
          <td><?= esc(substr((string) $p['pickup_date'], 0, 16)) ?></td>
          <td><?= esc((string) $p['item_description']) ?></td>
          <td><?= esc((string) $p['status']) ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php render_user_portal_end(); ?>

