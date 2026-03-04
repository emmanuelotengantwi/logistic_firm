<?php


require_once __DIR__ . '/includes/auth.php';

$user = current_user($pdo);

if ($user) {
    redirect(user_dashboard_path($user));
}

redirect('/logistic_firm/login.php');


