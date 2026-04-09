<?php


require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/spreadsheet_reader.php';

$admin = require_login($pdo, 'admin');
$error = null;
$success = get_flash('success');

function first_non_empty(array $row, array $keys, string $default = ''): string
{
    foreach ($keys as $key) {
        if (!array_key_exists($key, $row)) {
            continue;
        }
        $value = trim((string) $row[$key]);
        if ($value !== '') {
            return $value;
        }
    }
    return $default;
}

function find_user_for_ref(PDO $pdo, string $customerRef): ?array
{
    $findUserStmt = $pdo->prepare(
        'SELECT id, role FROM users
         WHERE role = "user" AND (
            lower(email) = lower(?) OR
            air_mark = ? OR
            sea_mark = ? OR
            id = ?
         )
         LIMIT 1'
    );
    $idGuess = ctype_digit($customerRef) ? (int) $customerRef : -1;
    $findUserStmt->execute([$customerRef, $customerRef, $customerRef, $idGuess]);
    return $findUserStmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_shipment') {
        $customerRef = trim((string) ($_POST['customer_ref'] ?? ''));
        $itemName = trim((string) ($_POST['item_name'] ?? ''));
        $supplierName = trim((string) ($_POST['supplier_name'] ?? ''));
        $trackingCode = trim((string) ($_POST['tracking_code'] ?? ''));
        $shippingMode = strtolower(trim((string) ($_POST['shipping_mode'] ?? 'air')));
        $ctn = max(1, (int) ($_POST['ctn'] ?? 1));
        $cbm = max(0, (float) ($_POST['cbm'] ?? 0));
        $weightKg = max(0, (float) ($_POST['weight_kg'] ?? 0));
        $receiveDate = trim((string) ($_POST['receive_date'] ?? ''));
        $etaDate = trim((string) ($_POST['eta_date'] ?? ''));
        $status = normalize_status((string) ($_POST['status'] ?? 'received'));

        if ($customerRef === '' || $itemName === '' || $trackingCode === '' || $receiveDate === '') {
            $error = 'Customer reference, item, tracking code, and receive date are required.';
        } elseif (!in_array($shippingMode, ['air', 'sea'], true)) {
            $error = 'Shipping mode must be air or sea.';
        } else {
            $targetUser = find_user_for_ref($pdo, $customerRef);

            if (!$targetUser) {
                $error = 'No customer found with that email, shipping mark, or ID.';
            } else {
                $shippingFee = calculate_shipping_fee($shippingMode, $cbm, $weightKg);

                $insertStmt = $pdo->prepare(
                    'INSERT INTO shipments (
                        user_id,
                        item_name,
                        supplier_name,
                        tracking_code,
                        ctn,
                        cbm,
                        weight_kg,
                        shipping_mode,
                        receive_date,
                        eta_date,
                        status,
                        shipping_fee,
                        created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );

                $insertStmt->execute([
                    (int) $targetUser['id'],
                    $itemName,
                    $supplierName,
                    $trackingCode,
                    $ctn,
                    $cbm,
                    $weightKg,
                    $shippingMode,
                    $receiveDate,
                    $etaDate,
                    $status,
                    $shippingFee,
                    (int) $admin['id'],
                ]);

                set_flash('success', 'Shipment logged successfully.');
                redirect('/logistic_firm/admin/dashboard.php');
            }
        }
    }

    if ($action === 'import_shipments') {
        $upload = $_FILES['shipment_sheet'] ?? null;
        if (!$upload || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = 'Please upload a valid CSV or XLSX file.';
        } else {
            $ext = strtolower(pathinfo((string) $upload['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['csv', 'xlsx'], true)) {
                $error = 'Only CSV and XLSX files are supported.';
            } elseif ($ext === 'xlsx' && !class_exists('ZipArchive')) {
                $error = 'XLSX import requires PHP Zip extension. For now, save the sheet as CSV and upload CSV.';
            } else {
                $rows = parse_spreadsheet_assoc((string) $upload['tmp_name']);
                if (!$rows) {
                    $error = 'No rows found in the uploaded file.';
                } else {
                    $insertStmt = $pdo->prepare(
                        'INSERT INTO shipments (
                            user_id,
                            item_name,
                            supplier_name,
                            tracking_code,
                            ctn,
                            cbm,
                            weight_kg,
                            shipping_mode,
                            receive_date,
                            eta_date,
                            status,
                            shipping_fee,
                            created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );

                    $imported = 0;
                    $skipped = 0;
                    $notes = [];

                    foreach ($rows as $line => $row) {
                        $customerRef = first_non_empty($row, ['customer_ref', 'email', 'shipping_mark', 'air_mark', 'sea_mark', 'user_id', 'customer']);
                        $itemName = first_non_empty($row, ['item_name', 'item', 'product_name', 'product']);
                        $trackingCode = first_non_empty($row, ['tracking_code', 'tracking', 'tracking_no', 'tracking_number']);
                        $shippingMode = strtolower(first_non_empty($row, ['shipping_mode', 'mode'], 'air'));
                        $supplierName = first_non_empty($row, ['supplier_name', 'supplier']);
                        $ctn = max(1, (int) first_non_empty($row, ['ctn', 'carton', 'qty'], '1'));
                        $cbm = max(0, (float) first_non_empty($row, ['cbm'], '0'));
                        $weightKg = max(0, (float) first_non_empty($row, ['weight_kg', 'weight', 'kg'], '0'));
                        $receiveDate = first_non_empty($row, ['receive_date', 'received_date', 'received_at', 'date_received', 'date'], date('Y-m-d H:i:s'));
                        $etaDate = first_non_empty($row, ['eta_date', 'eta', 'arrival_date']);
                        $status = normalize_status(first_non_empty($row, ['status'], 'received'));

                        if ($customerRef === '' || $itemName === '' || $trackingCode === '') {
                            $skipped++;
                            $notes[] = 'Row ' . ($line + 2) . ': missing required values.';
                            continue;
                        }

                        if (!in_array($shippingMode, ['air', 'sea'], true)) {
                            $shippingMode = 'air';
                        }

                        $targetUser = find_user_for_ref($pdo, $customerRef);
                        if (!$targetUser) {
                            $skipped++;
                            $notes[] = 'Row ' . ($line + 2) . ': user not found for ' . $customerRef . '.';
                            continue;
                        }

                        $shippingFee = calculate_shipping_fee($shippingMode, $cbm, $weightKg);
                        $insertStmt->execute([
                            (int) $targetUser['id'],
                            $itemName,
                            $supplierName,
                            $trackingCode,
                            $ctn,
                            $cbm,
                            $weightKg,
                            $shippingMode,
                            $receiveDate,
                            $etaDate,
                            $status,
                            $shippingFee,
                            (int) $admin['id'],
                        ]);
                        $imported++;
                    }

                    $message = "Import completed. Added {$imported} row(s), skipped {$skipped} row(s).";
                    if ($notes) {
                        $message .= ' Notes: ' . implode(' ', array_slice($notes, 0, 4));
                    }
                    set_flash('success', $message);
                    redirect('/logistic_firm/admin/dashboard.php');
                }
            }
        }
    }

    if ($action === 'update_status') {
        $shipmentId = (int) ($_POST['shipment_id'] ?? 0);
        $status = normalize_status((string) ($_POST['status'] ?? 'received'));

        if ($shipmentId > 0) {
            $updateStmt = $pdo->prepare('UPDATE shipments SET status = ? WHERE id = ?');
            $updateStmt->execute([$status, $shipmentId]);
            set_flash('success', 'Shipment status updated.');
            redirect('/logistic_firm/admin/dashboard.php');
        }
    }
}

$statsStmt = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM users WHERE role = "user") AS users_total,
        (SELECT COUNT(*) FROM shipments) AS shipments_total,
        (SELECT COUNT(*) FROM shipments WHERE status = "in_transit") AS in_transit,
        (SELECT COUNT(*) FROM shipments WHERE status = "completed") AS completed'
);
$stats = $statsStmt->fetch() ?: ['users_total' => 0, 'shipments_total' => 0, 'in_transit' => 0, 'completed' => 0];

$recentStmt = $pdo->query(
    'SELECT s.*, u.full_name, u.email, u.air_mark, u.sea_mark
     FROM shipments s
     INNER JOIN users u ON u.id = s.user_id
     ORDER BY datetime(s.receive_date) DESC, s.id DESC
     LIMIT 15'
);
$shipments = $recentStmt->fetchAll();

$usersStmt = $pdo->query(
    'SELECT id, full_name, email, air_mark, sea_mark
     FROM users
     WHERE role = "user"
     ORDER BY lower(full_name) ASC, id ASC
     LIMIT 5000'
);
$users = $usersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin Dashboard | Amooksco Logistic</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Outfit:wght@600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/logistic_firm/app.css" />
</head>
<body>
  <div class="dashboard-shell">
    <aside class="sidebar">
      <a class="brand" href="/logistic_firm/admin/dashboard.php">Amooksco Logistic ADMIN</a>
      <p class="side-title">Operations</p>
      <nav class="side-nav">
        <a class="active" href="/logistic_firm/admin/dashboard.php">Dashboard</a>
        <a href="#intake">Warehouse Intake</a>
        <a href="#shipment-log">Shipment Log</a>
      </nav>
      <p class="side-title">Account</p>
      <nav class="side-nav">
        <a href="/logistic_firm/logout.php">Sign Out</a>
      </nav>
    </aside>

    <main class="dashboard-main">
      <header class="dash-topbar">
        <h1>Admin Dashboard</h1>
        <div class="user-chip"><?= esc($admin['full_name']) ?></div>
      </header>

      <section class="dash-content">
        <?php if ($error): ?>
          <p class="alert error"><?= esc($error) ?></p>
        <?php endif; ?>
        <?php if ($success): ?>
          <p class="alert success"><?= esc($success) ?></p>
        <?php endif; ?>

        <div class="stat-grid">
          <article class="stat-card light">
            <h2>Registered Users</h2>
            <p><?= (int) $stats['users_total'] ?></p>
          </article>
          <article class="stat-card amber">
            <h2>Total Shipments</h2>
            <p><?= (int) $stats['shipments_total'] ?></p>
          </article>
          <article class="stat-card navy">
            <h2>In Transit / Completed</h2>
            <p><?= (int) $stats['in_transit'] ?> / <?= (int) $stats['completed'] ?></p>
          </article>
        </div>

	        <section class="table-card" id="intake">
	          <div class="table-head">
	            <h2>Warehouse Intake Form</h2>
	          </div>

	          <form method="post" class="intake-grid">
	            <input type="hidden" name="action" value="add_shipment" />
	            <label class="full-row">
	              Search (Filter customers)
	              <input type="search" placeholder="Type to filter the dropdown…" autocomplete="off" data-customer-filter />
	            </label>
	            <label>
	              Customer Name
	              <select name="customer_ref" data-customer-select required>
	                <option value="" selected disabled>Select a customer…</option>
	                <?php foreach ($users as $u): ?>
	                  <option value="<?= (int) $u['id'] ?>">
	                    <?= esc($u['full_name']) ?> — <?= esc($u['email']) ?>
	                  </option>
	                <?php endforeach; ?>
	              </select>
	            </label>
	            <label>
	              Item Name
	              <input type="text" name="item_name" required />
            </label>
            <label>
              Supplier Name
              <input type="text" name="supplier_name" />
            </label>
            <label>
              Tracking Code
              <input type="text" name="tracking_code" required />
            </label>
	            <label>
	              Shipping Mode
	              <select name="shipping_mode" data-shipping-mode>
	                <option value="air">Air Shipping (KG)</option>
	                <option value="sea">Sea Shipping (CBM)</option>
	              </select>
	            </label>
            <label>
              CTN
              <input type="number" name="ctn" min="1" value="1" required />
            </label>
	            <label data-mode-field="sea">
	              CBM (Sea)
	              <input type="number" name="cbm" step="0.01" min="0" value="0" required />
	            </label>
	            <label data-mode-field="air">
	              Weight KG (Air)
	              <input type="number" name="weight_kg" step="0.01" min="0" value="0" required />
	            </label>
            <label>
              Receive Date & Time
              <input type="datetime-local" name="receive_date" required />
            </label>
            <label>
              ETA Date
              <input type="date" name="eta_date" />
            </label>
            <label>
              Status
              <select name="status">
                <option value="received">Received</option>
                <option value="in_transit">In Transit</option>
                <option value="completed">Completed</option>
              </select>
            </label>
            <div class="full-row">
              <button class="btn" type="submit">Save Shipment</button>
            </div>
          </form>

	          <p class="note">Fee formula in this system: Air = KG x $<?= number_format(AIR_RATE_PER_KG, 2) ?>, Sea = CBM x $<?= number_format(SEA_RATE_PER_CBM, 2) ?>.</p>
	        </section>

          <section class="table-card">
            <div class="table-head">
              <h2>Bulk Upload (CSV / XLSX)</h2>
            </div>
            <form method="post" enctype="multipart/form-data" class="intake-grid">
              <input type="hidden" name="action" value="import_shipments" />
              <label class="full-row">
                Upload Sheet
                <input type="file" name="shipment_sheet" accept=".csv,.xlsx" required />
              </label>
              <div class="full-row">
                <p class="note">Required columns: customer_ref (or email/shipping_mark), item_name, tracking_code. Optional: shipping_mode, ctn, cbm, weight_kg, receive_date, eta_date, status, supplier_name.</p>
                <button class="btn" type="submit">Import Shipment Sheet</button>
              </div>
            </form>
          </section>

        <section class="table-card" id="shipment-log">
          <div class="table-head">
            <h2>Recent Warehouse Shipments</h2>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <th>Customer</th>
                  <th>Item</th>
                  <th>Tracking</th>
                  <th>Mode</th>
                  <th>CTN</th>
                  <th>CBM</th>
                  <th>KG</th>
                  <th>Receive Date</th>
                  <th>ETA</th>
                  <th>Fee</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$shipments): ?>
                  <tr>
                    <td colspan="13">No shipment data yet.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($shipments as $index => $shipment): ?>
                    <tr>
                      <td><?= $index + 1 ?></td>
	                      <td>
	                        <?= esc($shipment['full_name']) ?><br />
	                        <small><?= esc($shipment['email']) ?></small><br />
	                        <?php
	                          $mark = ((string) $shipment['shipping_mode'] === 'sea')
	                            ? (string) $shipment['sea_mark']
	                            : (string) $shipment['air_mark'];
	                        ?>
	                        <small><?= esc($mark) ?></small>
	                      </td>
                      <td><?= esc($shipment['item_name']) ?></td>
                      <td><?= esc($shipment['tracking_code']) ?></td>
                      <td><?= esc(strtoupper($shipment['shipping_mode'])) ?></td>
                      <td><?= (int) $shipment['ctn'] ?></td>
	                      <td><?= number_format((float) $shipment['cbm'], 4) ?></td>
                      <td><?= number_format((float) $shipment['weight_kg'], 2) ?></td>
                      <td><?= esc(substr((string) $shipment['receive_date'], 0, 16)) ?></td>
                      <td><?= esc((string) ($shipment['eta_date'] ?: '-')) ?></td>
                      <td>$<?= number_format((float) $shipment['shipping_fee'], 2) ?></td>
                      <td><span class="status <?= esc((string) $shipment['status']) ?>"><?= esc(str_replace('_', ' ', (string) $shipment['status'])) ?></span></td>
                      <td>
                        <form method="post" class="status-form">
                          <input type="hidden" name="action" value="update_status" />
                          <input type="hidden" name="shipment_id" value="<?= (int) $shipment['id'] ?>" />
                          <select name="status">
                            <option value="received" <?= $shipment['status'] === 'received' ? 'selected' : '' ?>>Received</option>
                            <option value="in_transit" <?= $shipment['status'] === 'in_transit' ? 'selected' : '' ?>>In Transit</option>
                            <option value="completed" <?= $shipment['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                          </select>
                          <button type="submit">Update</button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </section>
    </main>
	  </div>
	  <script src="admin.js"></script>
	</body>
	</html>
