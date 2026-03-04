<?php

require_once __DIR__ . '/../includes/user_portal.php';

$user = require_login($pdo, 'user');
render_user_portal_start($user, 'cbm', 'CBM Calculator');
?>
<section class="table-card pad-card">
  <h2>Sea Shipping CBM Calculator</h2>
  <p>Enter dimensions in centimeters.</p>
  <form class="inline-form" id="cbmForm">
    <label>Length (cm)<input type="number" id="lengthCm" min="0" step="0.01" required /></label>
    <label>Width (cm)<input type="number" id="widthCm" min="0" step="0.01" required /></label>
    <label>Height (cm)<input type="number" id="heightCm" min="0" step="0.01" required /></label>
    <label>Quantity<input type="number" id="qty" min="1" value="1" required /></label>
    <button class="btn" type="submit">Calculate</button>
  </form>
  <p id="cbmOutput" class="result-line"></p>
</section>

<section class="table-card pad-card">
  <h2>Air Shipping KG Estimate</h2>
  <form class="inline-form" id="airForm">
    <label>Weight (kg)<input type="number" id="airWeight" min="0" step="0.01" required /></label>
    <button class="btn" type="submit">Calculate</button>
  </form>
  <p id="airOutput" class="result-line"></p>
</section>

<script>
const seaRate = <?= json_encode(SEA_RATE_PER_CBM) ?>;
const airRate = <?= json_encode(AIR_RATE_PER_KG) ?>;

document.getElementById('cbmForm').addEventListener('submit', function (e) {
  e.preventDefault();
  const l = parseFloat(document.getElementById('lengthCm').value) || 0;
  const w = parseFloat(document.getElementById('widthCm').value) || 0;
  const h = parseFloat(document.getElementById('heightCm').value) || 0;
  const q = parseFloat(document.getElementById('qty').value) || 0;
  const cbm = ((l * w * h) / 1000000) * q;
  const fee = cbm * seaRate;
  document.getElementById('cbmOutput').textContent = `CBM: ${cbm.toFixed(4)} | Estimated Sea Fee: $${fee.toFixed(2)}`;
});

document.getElementById('airForm').addEventListener('submit', function (e) {
  e.preventDefault();
  const kg = parseFloat(document.getElementById('airWeight').value) || 0;
  const fee = kg * airRate;
  document.getElementById('airOutput').textContent = `Weight: ${kg.toFixed(2)} KG | Estimated Air Fee: $${fee.toFixed(2)}`;
});
</script>
<?php render_user_portal_end(); ?>

