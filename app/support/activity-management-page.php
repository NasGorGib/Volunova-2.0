<?php
require __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/view.php';
require __DIR__ . '/../models/Activity.php';
require __DIR__ . '/../models/ActivityManagement.php';
require __DIR__ . '/../controllers/ActivityManagementController.php';
require __DIR__ . '/../controllers/OrganizerActivityController.php';
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST'); out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
if ($method === 'GET' && !isset($_SESSION['user_id'])) {
    header('Location: volunova-login.html', true, 303); exit;
}
$account = requireAccountRole($conn, User::ROLE_ORGANIZER);
$activityModel = new Activity($conn);
$result = null;
$formValues = [];
$operationToken = bin2hex(random_bytes(32));
$isJson = str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
$data = $method === 'POST' ? ($isJson ? input() : $_POST) : [];
if ($method === 'POST') {
    $result = (new ActivityManagementController(new ActivityManagement($conn)))->handle((int) $account['id'], $data,
        $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null), $managementAction);
    if ($isJson) {
        $status = $result['status']; unset($result['status']); out($result['ok'], $result['message'], $result, $status);
    }
    if ($result['ok']) {
        $_SESSION['publication_feedback'] = ['ok' => true, 'message' => $result['message']];
        header('Location: kegiatan-saya.php' . ($managementAction === 'edit' ? '?id=' . $result['activity']['id'] : ''), true, 303); exit;
    }
}
$read = (new OrganizerActivityController($activityModel))->read((int) $account['id'],
    ['id' => $method === 'GET' ? ($_GET['id'] ?? '') : (is_scalar($data['activity_id'] ?? null) ? (string) $data['activity_id'] : '')]);
$activity = $read['activity'] ?? null;
$canManage = $activity && $activity['status'] === 'draft' && in_array($activity['publication_status'], ['draft', 'rejected'], true);
if (!$read['ok']) {
    if (!$result) $result = $read;
} elseif (!$canManage && !$result) {
    $result = ['ok' => false, 'message' => 'Hanya kegiatan draft atau ditolak yang boleh diubah atau dihapus.', 'code' => 'ACTIVITY_LOCKED', 'status' => 409];
}
if ($activity) {
    foreach (['category', 'judul', 'ringkas', 'deskripsi', 'lokasi', 'kuota'] as $field) $formValues[$field] = (string) $activity[$field];
    foreach (['mulai_at' => 'mulai', 'selesai_at' => 'selesai', 'batas_pendaftaran_at' => 'batas_pendaftaran'] as $field => $key) {
        $formValues[$field] = $activity[$key] ? substr($activity[$key], 0, 16) : '';
    }
    if (!$activity['batas_pendaftaran_diisi']) $formValues['batas_pendaftaran_at'] = '';
}
$contentVersion = (string) ($activity['content_version'] ?? '');
$publicationVersion = (string) ($activity['publication_version'] ?? '');
if ($method === 'POST') {
    // Preserve submitted versions/token on failure: never turn an old form into a fresh overwrite.
    $contentVersion = is_scalar($data['content_version'] ?? null) ? (string) $data['content_version'] : '';
    $publicationVersion = is_scalar($data['publication_version'] ?? null) ? (string) $data['publication_version'] : '';
    foreach (array_keys($formValues) as $field) $formValues[$field] = is_string($data[$field] ?? null) ? $data[$field] : '';
    if (is_string($data['operation_token'] ?? null) && preg_match('/^[a-f0-9]{64}$/D', $data['operation_token'])) $operationToken = $data['operation_token'];
}
$errors = $result['errors'] ?? [];
$minStart = (new DateTimeImmutable('+1 minute', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d\TH:i');
$activeOrganizerPage = 'mine';
http_response_code($result['status'] ?? 200);
header('Content-Type: text/html; charset=utf-8');
if ($managementAction === 'delete' || !$activity || !$canManage) {
    require __DIR__ . '/../views/activity-delete.php';
} else {
    $isEditing = true;
    require __DIR__ . '/../views/activity-create.php';
}
