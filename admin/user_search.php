<?php

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');

$user = current_user($pdo);
if (!$user || ($user['role'] ?? null) !== 'admin') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$query = trim((string) ($_GET['q'] ?? ''));

if ($query === '') {
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, air_mark, sea_mark
         FROM users
         WHERE role = "user"
         ORDER BY lower(full_name) ASC, id ASC
         LIMIT 200'
    );
    $stmt->execute();

    echo json_encode($stmt->fetchAll() ?: []);
    exit;
}

$needle = strtolower($query);
$like = '%' . $needle . '%';

$stmt = $pdo->prepare(
    'SELECT id, full_name, email, air_mark, sea_mark
     FROM users
     WHERE role = "user" AND (
        lower(full_name) LIKE ? OR
        lower(email) LIKE ? OR
        lower(air_mark) LIKE ? OR
        lower(sea_mark) LIKE ?
     )
     ORDER BY full_name ASC
     LIMIT 20'
);

$stmt->execute([$like, $like, $like, $like]);

echo json_encode($stmt->fetchAll() ?: []);
