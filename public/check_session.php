<?php
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/support/csrf.php';
require_once __DIR__ . '/../app/support/auth.php';
require_once __DIR__ . '/../app/support/account-display.php';

$account = isset($_SESSION['user_id']) ? currentAccount($conn) : null;
echo json_encode([
    'loggedIn' => $account !== null,
    'nama' => $account['nama'] ?? null,
    'role' => $account['role'] ?? null,
    'roleSelectionRequired' => $account !== null && $account['role'] === null,
    'verificationStatus' => $account['verification_status'] ?? null,
    'csrfToken' => $account !== null ? csrfToken() : null,
    'display' => $account !== null ? accountDisplay($conn, $account) : null
]);
