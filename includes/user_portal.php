<?php

require_once __DIR__ . '/auth.php';

function user_nav_items(): array
{
    return [
        ['key' => 'dashboard', 'label' => 'My Dashboard', 'href' => '/logistic_firm/user/dashboard.php', 'group' => 'Services'],
        ['key' => 'address', 'label' => 'My NAKS Address', 'href' => '/logistic_firm/user/address.php', 'group' => 'Services'],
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

    echo '<!DOCTYPE html>';
    echo '<html lang="en">';
    echo '<head>';
    echo '  <meta charset="UTF-8" />';
    echo '  <meta name="viewport" content="width=device-width, initial-scale=1.0" />';
    echo '  <title>' . esc($pageTitle) . ' | NAKS LOGISTICS</title>';
    echo '  <link rel="preconnect" href="https://fonts.googleapis.com" />';
    echo '  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />';
    echo '  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Outfit:wght@600;700&display=swap" rel="stylesheet" />';
    echo '  <link rel="stylesheet" href="/logistic_firm/app.css" />';
    echo '</head>';
    echo '<body>';
    echo '  <div class="dashboard-shell">';
    echo '    <aside class="sidebar">';
    echo '      <a class="brand" href="/logistic_firm/user/dashboard.php">NAKS</a>';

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
    echo '    <main class="dashboard-main">';
    echo '      <header class="dash-topbar">';
    echo '        <h1>' . esc($pageTitle) . '</h1>';
    echo '        <div class="user-chip">' . esc($user['full_name']) . '</div>';
    echo '      </header>';
    echo '      <section class="dash-content">';
}

function render_user_portal_end(): void
{
    echo '      </section>';
    echo '    </main>';
    echo '  </div>';
    echo '</body>';
    echo '</html>';
}

