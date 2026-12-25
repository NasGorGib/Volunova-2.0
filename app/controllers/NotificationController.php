<?php
class NotificationController
{
    private Notification $notifications;
    public function __construct(Notification $notifications) { $this->notifications = $notifications; }

    public function read(int $userId, array $query): array
    {
        $page = filter_var($query['page'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        if (!$page) return ['ok' => false, 'message' => 'Halaman notifikasi tidak valid.', 'status' => 422];
        try { return ['ok' => true, 'message' => '', 'status' => 200] + $this->notifications->read($userId, $page); }
        catch (Throwable $error) {
            error_log('Volunova notifications: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'Notifikasi belum dapat dimuat. Silakan coba lagi.', 'status' => 500];
        }
    }

    public function markRead(int $userId, array $data, $token): array
    {
        if (!validCsrfToken($token)) return ['ok' => false, 'message' => 'Sesi formulir tidak valid.', 'code' => 'CSRF_INVALID', 'status' => 403];
        $id = filter_var($data['notification_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) return ['ok' => false, 'message' => 'Notifikasi tidak valid.', 'status' => 422];
        try {
            $destination = $this->notifications->markRead($userId, $id);
            if ($destination === null) return ['ok' => false, 'message' => 'Notifikasi tidak ditemukan pada akun Anda.', 'status' => 404];
            return ['ok' => true, 'message' => 'Notifikasi ditandai sudah dibaca.', 'destination' => $destination,
                'unreadCount' => $this->notifications->unreadCount($userId), 'status' => 200];
        } catch (Throwable $error) {
            error_log('Volunova notification read: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'Notifikasi belum dapat diperbarui.', 'status' => $error->getCode() === 401 ? 401 : 500];
        }
    }
}
