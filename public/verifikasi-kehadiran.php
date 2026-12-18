<?php
require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../app/support/auth.php';
require __DIR__ . '/../app/support/csrf.php';
require __DIR__ . '/../app/models/ActivityAttendance.php';
require __DIR__ . '/../app/controllers/AttendanceController.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
}
$account = requireAccountRole($conn, User::ROLE_ORGANIZER);
$isJson = str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
$data = $isJson ? input() : $_POST;
$result = (new AttendanceController(new ActivityAttendance($conn)))->record((int) $account['id'], $data, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['csrf_token'] ?? null));
if ($isJson) {
    $status = $result['status'];
    unset($result['status']);
    out($result['ok'], $result['message'], $result, $status);
}
$_SESSION['attendance_feedback'] = ['ok' => $result['ok'], 'message' => $result['message'], 'code' => $result['code'] ?? null];
$activityId = ActivityAttendance::integer($data['activity_id'] ?? null, 1);
$id = ActivityAttendance::integer($data['registration_id'] ?? null, 1);
$target = $activityId ? 'kehadiran-kegiatan.php?activity_id=' . $activityId . ($id ? '&registration_id=' . $id : '') : 'kegiatan-saya.php';
header('Location: ' . $target, true, 303);
