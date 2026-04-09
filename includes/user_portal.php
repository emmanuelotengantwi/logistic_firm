<?php

require_once __DIR__ . '/auth.php';

function user_nav_items(): array
{
    return [
        ['key' => 'dashboard', 'label' => 'My Dashboard', 'href' => '/logistic_firm/user/dashboard.php', 'group' => 'Services'],
        ['key' => 'address', 'label' => 'My Warehouse Address', 'href' => '/logistic_firm/user/address.php', 'group' => 'Services'],
        ['key' => 'shipments', 'label' => 'My Shipment', 'href' => '/logistic_firm/user/shipments.php', 'group' => 'Services'],
        ['key' => 'packing', 'label' => 'My Packing List', 'href' => '/logistic_firm/user/packing-list.php', 'group' => 'Services'],
        ['key' => 'track', 'label' => 'Track your Shipment', 'href' => '/logistic_firm/user/track-shipment.php', 'group' => 'Services'],
        ['key' => 'payments', 'label' => 'My Payments', 'href' => '/logistic_firm/user/payments.php', 'group' => 'Services'],
        ['key' => 'invoices', 'label' => 'My Invoices', 'href' => '/logistic_firm/user/invoices.php', 'group' => 'Services'],
        ['key' => 'wallet', 'label' => 'My Wallet', 'href' => '/logistic_firm/user/wallet.php', 'group' => 'Services'],
        ['key' => 'cbm', 'label' => 'CBM Calculator', 'href' => '/logistic_firm/user/cbm-calculator.php', 'group' => 'Services'],
        ['key' => 'complaint', 'label' => 'Lodge a Complaint', 'href' => '/logistic_firm/user/complaint.php', 'group' => 'Services'],
        ['key' => 'pickups', 'label' => 'Pick-ups', 'href' => '/logistic_firm/user/pickups.php', 'group' => 'Operations'],
        ['key' => 'topup-history', 'label' => 'Top-Up history', 'href' => '/logistic_firm/user/topup-history.php', 'group' => 'Reports'],
    ];
}

function get_user_counts(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
        'SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = "in_transit" THEN 1 ELSE 0 END) AS in_transit,
            SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS completed
         FROM shipments
         WHERE user_id = ?'
    );
    $stmt->execute([$userId]);

    return $stmt->fetch() ?: ['total' => 0, 'in_transit' => 0, 'completed' => 0];
}

function render_user_portal_start(array $user, string $activeKey, string $pageTitle): void
{
    $navItems = user_nav_items();
    $groups = ['Services', 'Operations', 'Reports', 'Account'];
    $searchTargets = [
        'dashboard' => 'recentShipmentTable',
    ];
    $searchTarget = $searchTargets[$activeKey] ?? null;

    echo '<!DOCTYPE html>';
    echo '<html lang="en">';
    echo '<head>';
    echo '  <meta charset="UTF-8" />';
    echo '  <meta name="viewport" content="width=device-width, initial-scale=1.0" />';
    echo '  <title>' . esc($pageTitle) . ' | Amooksco Logistic</title>';
    echo '  <meta name="theme-color" content="#111827" />';
    echo '  <link rel="preconnect" href="https://fonts.googleapis.com" />';
    echo '  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />';
    echo '  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Outfit:wght@600;700&display=swap" rel="stylesheet" />';
    echo '  <link rel="stylesheet" href="/logistic_firm/app.css" />';
    echo '</head>';
    echo '<body class="portal-body">';
	    echo '  <div class="dashboard-shell">';
	    echo '    <aside class="sidebar">';
	    echo '      <a class="brand" href="/logistic_firm/user/dashboard.php">';
	    echo '        <img class="brand-logo" src="/logistic_firm/assets/amooksco.jpeg" alt="Amooksco Logistic" />';
	    echo '        <span class="brand-text">Amooksco</span>';
	    echo '      </a>';

    foreach ($groups as $group) {
        echo '      <p class="side-title">' . esc($group) . '</p>';
        echo '      <nav class="side-nav">';

        foreach ($navItems as $item) {
            if ($item['group'] !== $group) {
                continue;
            }
            $activeClass = $item['key'] === $activeKey ? ' class="active"' : '';
            echo '        <a' . $activeClass . ' href="' . esc($item['href']) . '">' . esc($item['label']) . '</a>';
        }

        if ($group === 'Account') {
            echo '        <a href="/logistic_firm/logout.php">Sign Out</a>';
        }

        echo '      </nav>';
    }

	    echo '    </aside>';
	    echo '    <div class="sidebar-backdrop" data-sidebar-backdrop aria-hidden="true"></div>';
		    echo '    <main class="dashboard-main">';
		    echo '      <header class="dash-topbar">';
		    echo '        <button type="button" class="icon-btn side-toggle" data-sidebar-toggle aria-label="Toggle menu">';
		    echo '          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18"/><path d="M3 12h18"/><path d="M3 18h18"/></svg>';
		    echo '        </button>';
		    echo '        <div class="dash-title">';
		    echo '          <img class="dash-logo" src="/logistic_firm/assets/amooksco.jpeg" alt="" aria-hidden="true" />';
		    echo '          <h1>' . esc($pageTitle) . '</h1>';
		    echo '        </div>';

		    if ($searchTarget) {
		        echo '        <label class="top-search">';
		        echo '          <span class="sr-only">Search</span>';
		        echo '          <svg class="top-search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>';
		        echo '          <input class="search" type="search" placeholder="Search shipments..." autocomplete="off" data-table-filter="#' . esc($searchTarget) . '" />';
		        echo '        </label>';
		    }

		    echo '        <div class="dash-actions">';
		    echo '          <button type="button" class="icon-btn" data-action="fullscreen" aria-label="Toggle fullscreen">';
		    echo '            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M16 3h3a2 2 0 0 1 2 2v3"/><path d="M8 21H5a2 2 0 0 1-2-2v-3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg>';
		    echo '          </button>';
		    echo '          <button type="button" class="icon-btn" aria-label="Notifications">';
		    echo '            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 8a6 6 0 10-12 0c0 7-3 7-3 7h18s-3 0-3-7"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>';
		    echo '            <span class="notify-dot" aria-hidden="true"></span>';
		    echo '          </button>';
		    echo '          <details class="user-menu">';
		    echo '            <summary class="user-chip">';
		    echo '              <span>' . esc($user['full_name']) . '</span>';
		    echo '              <svg class="chev" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg>';
		    echo '            </summary>';
		    echo '            <div class="user-menu-pop">';
		    echo '              <div class="user-menu-meta">';
		    echo '                <p class="user-menu-name">' . esc($user['full_name']) . '</p>';
		    echo '                <p class="user-menu-sub">Air: <strong>' . esc((string) ($user['air_mark'] ?? '')) . '</strong> &middot; Sea: <strong>' . esc((string) ($user['sea_mark'] ?? '')) . '</strong></p>';
		    echo '              </div>';
		    echo '              <a class="user-menu-link" href="/logistic_firm/logout.php">Sign out</a>';
		    echo '            </div>';
		    echo '          </details>';
		    echo '        </div>';
		    echo '      </header>';
		    echo '      <section class="dash-content">';
}

function render_shipping_mark_generator(array $user, bool $wrap = true): void
{
    $fullName = esc((string) ($user['full_name'] ?? ''));
    $phone = esc((string) ($user['phone'] ?? ''));
    $airMark = esc((string) ($user['air_mark'] ?? ''));
    $seaMark = esc((string) ($user['sea_mark'] ?? ''));

    $open = $wrap
        ? '  <section class="table-card pad-card mark-generator"'
        : '  <div class="mark-generator"';

    $close = $wrap ? '  </section>' : '  </div>';

    echo $open . ' data-shipping-mark data-sm-air-mark="' . $airMark . '" data-sm-sea-mark="' . $seaMark . '">';
    echo '    <h2>Shipping Mark Generator</h2>';
    echo '    <p class="mark-help">Generate your shipping mark + the correct warehouse address (Air normal, Air battery, or Sea).</p>';

    echo '    <div class="inline-form">';
    echo '      <label>Client / Business Name<input type="text" data-sm="name" value="' . $fullName . '" /></label>';
    echo '      <label>Phone (Telephone)<input type="tel" data-sm="phone" value="' . $phone . '" placeholder="+233..." /></label>';
    echo '      <label>Shipping Method<select data-sm="method"><option value="air">Air cargo</option><option value="sea">Sea shipping</option></select></label>';
    echo '      <label data-sm-air>Air cargo type<select data-sm="airType"><option value="normal">Normal goods</option><option value="battery">Battery goods</option></select></label>';
    echo '    </div>';

    echo '    <label class="copy-label">Shipping Mark</label>';
    echo '    <input type="text" readonly data-sm="mark" />';

    echo '    <label class="copy-label">Address (Copy & send to your supplier)</label>';
    echo '    <textarea rows="7" readonly data-sm="address"></textarea>';

    echo '    <div class="mark-actions">';
    echo '      <button type="button" class="btn btn-xs" data-sm-action="copyMark">Copy mark</button>';
    echo '      <button type="button" class="btn btn-xs" data-sm-action="copyAddress">Copy address</button>';
    echo '      <button type="button" class="btn btn-xs" data-sm-action="print">Print label</button>';
    echo '    </div>';
    echo $close;
}

function render_user_portal_end(): void
{
    echo '      </section>';
    echo '    </main>';
    echo '  </div>';
    echo '  <script src="/logistic_firm/script.js"></script>';
    echo '</body>';
    echo '</html>';
}
