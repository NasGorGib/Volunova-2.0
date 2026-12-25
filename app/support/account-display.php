<?php
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/ProfilePhoto.php';

function accountDisplay(mysqli $conn, array $account): array
{
    $display = ['username' => $account['nama'], 'roleLabel' => accountRoleLabel($account['role']),
        'photoUrl' => null, 'unreadCount' => null];
    try {
        $display['photoUrl'] = (new ProfilePhoto($conn))->url((int) $account['id']);
        $display['unreadCount'] = (new Notification($conn))->unreadCount((int) $account['id']);
    } catch (Throwable $error) {
        error_log('Volunova account display: ' . $error->getMessage());
        $display['unavailable'] = true; // A failed count is unknown, not zero.
    }
    return $display;
}

function accountRoleLabel(?string $role): string
{
    return ['volunteer' => 'Volunteer', 'organizer' => 'Organizer', 'admin' => 'Admin'][$role ?? ''] ?? 'Belum memilih peran';
}
