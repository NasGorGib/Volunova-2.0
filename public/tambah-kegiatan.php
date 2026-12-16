<?php
require __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../app/support/auth.php';
require_once __DIR__ . '/../app/support/csrf.php';
require_once __DIR__ . '/../app/support/view.php';
require __DIR__ . '/../app/models/Activity.php';
require __DIR__ . '/../app/controllers/OrganizerActivityController.php';

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
if ($method === 'GET' && !isset($_SESSION['user_id'])) {
    header('Location: volunova-login.html', true, 303);
    exit;
}
$account = requireAccountRole($conn, User::ROLE_ORGANIZER);
$result = null;
$formValues = [];
$creationToken = bin2hex(random_bytes(32));
if ($method === 'POST') {
    $isJson = str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
    $data = $isJson ? input() : $_POST;
    $result = (new OrganizerActivityController(new Activity($conn)))->create(
        (int) $account['id'], $data, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null)
    );
    if ($isJson) {
        $status = $result['status'];
        unset($result['status']);
        out($result['ok'], $result['message'], $result, $status);
    }
    if ($result['ok']) {
        header('Location: kegiatan-saya.php?id=' . $result['activity']['id'], true, 303);
        exit;
    }
    http_response_code($result['status']);
    foreach (['category', 'judul', 'ringkas', 'deskripsi', 'lokasi', 'kuota', 'mulai_at', 'selesai_at', 'batas_pendaftaran_at'] as $field) {
        $formValues[$field] = is_string($data[$field] ?? null) ? $data[$field] : '';
    }
    if (is_string($data['creation_token'] ?? null) && preg_match('/^[a-f0-9]{64}$/D', $data['creation_token'])) $creationToken = $data['creation_token'];
}
$errors = $result['errors'] ?? [];
$minStart = (new DateTimeImmutable('+1 minute', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d\TH:i');
$activeOrganizerPage = 'new';
header('Content-Type: text/html; charset=utf-8');
require __DIR__ . '/../app/views/activity-create.php';
