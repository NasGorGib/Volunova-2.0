<?php
/** Menghubungkan permintaan HTTP dengan operasi Notifikasi. */
require_once __DIR__ . '/../models/Domain.php';

function read_notification(mysqli $conn, int $userId, array $query): array
{
    $notifikasi = new Notifikasi($conn);
    $page = filter_var($query['page'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    if (!$page) return ['ok' => false, 'message' => 'Halaman notifikasi tidak valid.', 'status' => 422];
    try { return ['ok' => true, 'message' => '', 'status' => 200] + $notifikasi->lihatDaftar($userId, $page); }
    catch (Throwable $error) {
        error_log('Volunova notifications: ' . $error->getMessage());
        return ['ok' => false, 'message' => 'Notifikasi belum dapat dimuat. Silakan coba lagi.', 'status' => 500];
    }
}

function mark_read_notification(mysqli $conn, int $userId, array $data, $token): array
{
    $notifikasi = new Notifikasi($conn);
    if (!validCsrfToken($token)) return ['ok' => false, 'message' => 'Sesi formulir tidak valid.', 'code' => 'CSRF_INVALID', 'status' => 403];
    $id = filter_var($data['notification_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) return ['ok' => false, 'message' => 'Notifikasi tidak valid.', 'status' => 422];
    try {
        $destination = $notifikasi->tandaiDibaca($userId, $id);
        if ($destination === null) return ['ok' => false, 'message' => 'Notifikasi tidak ditemukan pada akun Anda.', 'status' => 404];
        return ['ok' => true, 'message' => 'Notifikasi ditandai sudah dibaca.', 'destination' => $destination,
            'unreadCount' => $notifikasi->hitungBelumDibaca($userId), 'status' => 200];
    } catch (Throwable $error) {
        error_log('Volunova notification read: ' . $error->getMessage());
        return ['ok' => false, 'message' => 'Notifikasi belum dapat diperbarui.', 'status' => $error->getCode() === 401 ? 401 : 500];
    }
}
