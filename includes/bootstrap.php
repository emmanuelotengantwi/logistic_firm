<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

date_default_timezone_set('Africa/Accra');

const AIR_RATE_PER_KG = 12.00;
const SEA_RATE_PER_CBM = 250.00;

$dbPath = __DIR__ . '/../data/logistics.db';
$dbDir = dirname($dbPath);

if (!is_dir($dbDir)) {
    mkdir($dbDir, 0777, true);
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        full_name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        phone TEXT,
        address TEXT,
        role TEXT NOT NULL DEFAULT "user",
        air_mark TEXT,
        sea_mark TEXT,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )'
);

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS shipments (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        item_name TEXT NOT NULL,
        supplier_name TEXT,
        tracking_code TEXT NOT NULL,
        ctn INTEGER NOT NULL DEFAULT 1,
        cbm REAL NOT NULL DEFAULT 0,
        weight_kg REAL NOT NULL DEFAULT 0,
        shipping_mode TEXT NOT NULL,
        receive_date TEXT NOT NULL,
        eta_date TEXT,
        status TEXT NOT NULL DEFAULT "received",
        shipping_fee REAL NOT NULL DEFAULT 0,
        created_by INTEGER,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )'
);

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS complaints (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        subject TEXT NOT NULL,
        message TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT "open",
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )'
);

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS pickups (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        pickup_address TEXT NOT NULL,
        pickup_date TEXT NOT NULL,
        item_description TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT "pending",
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )'
);

$pdo->exec(
    'CREATE TABLE IF NOT EXISTS wallet_topups (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        amount REAL NOT NULL,
        payment_method TEXT NOT NULL,
        reference TEXT,
        status TEXT NOT NULL DEFAULT "approved",
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id)
    )'
);

$pdo->exec('CREATE INDEX IF NOT EXISTS idx_shipments_user_id ON shipments(user_id)');
$pdo->exec('CREATE INDEX IF NOT EXISTS idx_shipments_status ON shipments(status)');
$pdo->exec('CREATE INDEX IF NOT EXISTS idx_users_marks ON users(air_mark, sea_mark)');
$pdo->exec('CREATE INDEX IF NOT EXISTS idx_complaints_user_id ON complaints(user_id)');
$pdo->exec('CREATE INDEX IF NOT EXISTS idx_pickups_user_id ON pickups(user_id)');
$pdo->exec('CREATE INDEX IF NOT EXISTS idx_topups_user_id ON wallet_topups(user_id)');

// Migrate old admin email if it still exists
$pdo->prepare('UPDATE users SET email = ? WHERE email = ? AND role = "admin"')
    ->execute(['admin@amooksco.com', 'admin@NAKS.com']);

$adminEmail = 'admin@amooksco.com';
$adminExistsStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$adminExistsStmt->execute([$adminEmail]);

if (!$adminExistsStmt->fetch()) {
    $insertAdminStmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role, air_mark, sea_mark)
         VALUES (?, ?, ?, "admin", ?, ?)'
    );

    $insertAdminStmt->execute([
        'System Admin',
        $adminEmail,
        password_hash('Admin@123', PASSWORD_DEFAULT),
        'ADMIN-AIR',
        'ADMIN-SEA',
    ]);
}

