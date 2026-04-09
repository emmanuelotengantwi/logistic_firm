<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');

render_user_portal_start($user, 'address', 'My Amooksco Address');
?>
<section class="table-card pad-card">
  <h2>My Warehouse Address</h2>
  <p>Use your shipping marks when purchasing from suppliers so your goods are matched to your account.</p>
  <div class="mark-box"><strong>Air Mark:</strong> <?= esc((string) $user['air_mark']) ?></div>
  <div class="mark-box"><strong>Sea Mark:</strong> <?= esc((string) $user['sea_mark']) ?></div>

  <?php render_shipping_mark_generator($user, false); ?>
</section>
<?php render_user_portal_end(); ?>
