<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');

$airAddressText = "Region: 中国境内(不含港澳台)\n"
    . "Province/City/District: 广东省 佛山市 南海区\n"
    . "Address: 里水镇洲村深坑工业区自编23号 里德仓\n"
    . "Receiver: AMOOKSCO Euluk 5 Ent - {$user['full_name']}\n"
    . "Phone: +86 17612045049\n"
    . "Zip Code: 528200\n"
    . "Shipping Mark: {$user['air_mark']}\n"
    . "Note: Write shipping mark clearly on parcel label.";

$seaAddressText = "Region: 中国境内(不含港澳台)\n"
    . "Province/City/District: 广东省 佛山市 南海区\n"
    . "Address: 里水镇洲村深坑工业区自编23号 里德仓\n"
    . "Receiver: AMOOKSCO Euluk 5 Ent - {$user['full_name']}\n"
    . "Phone: +86 17612045049\n"
    . "Zip Code: 528200\n"
    . "Shipping Mark: {$user['sea_mark']}\n"
    . "Note: Write shipping mark clearly on parcel label.";

render_user_portal_start($user, 'address', 'My NAKS Address');
?>
<div class="info-grid">
  <section class="table-card pad-card">
    <h2>Your Shipping Marks</h2>
    <p>Use these shipping marks when purchasing from suppliers so your goods are matched to your account.</p>
    <div class="mark-box"><strong>Air Mark:</strong> <?= esc((string) $user['air_mark']) ?></div>
    <div class="mark-box"><strong>Sea Mark:</strong> <?= esc((string) $user['sea_mark']) ?></div>
  </section>

  <section class="table-card pad-card">
    <h2>Warehouse Address</h2>
    <p>Copy and paste this exactly into supplier checkout auto-fill.</p>
    <label class="copy-label">Air Shipping Address Text</label>
    <textarea id="airAddressText" rows="9" readonly><?= esc($airAddressText) ?></textarea>
    <button class="btn copy-btn" type="button" data-copy-target="airAddressText">Copy Air Address</button>

    <label class="copy-label">Sea Shipping Address Text</label>
    <textarea id="seaAddressText" rows="9" readonly><?= esc($seaAddressText) ?></textarea>
    <button class="btn copy-btn" type="button" data-copy-target="seaAddressText">Copy Sea Address</button>
    <p id="copyStatus" class="result-line"></p>
  </section>
</div>
<script>
document.querySelectorAll('.copy-btn').forEach((btn) => {
  btn.addEventListener('click', async () => {
    const target = btn.getAttribute('data-copy-target');
    const el = document.getElementById(target);
    const status = document.getElementById('copyStatus');
    if (!el) return;
    try {
      await navigator.clipboard.writeText(el.value);
      status.textContent = 'Address copied successfully.';
    } catch (e) {
      el.select();
      document.execCommand('copy');
      status.textContent = 'Address copied successfully.';
    }
  });
});
</script>
<?php render_user_portal_end(); ?>


