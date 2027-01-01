<?php
require_once __DIR__ . '/../models/Domain.php';
function accountDisplay(mysqli $conn, array $account): array
{
    $display = ['username' => $account['nama'], 'roleLabel' => accountRoleLabel($account['role']),
        'photoUrl' => null, 'unreadCount' => null];
    try {
        $display['photoUrl'] = (new Profil($conn))->url((int) $account['id']);
        $display['unreadCount'] = (new Notifikasi($conn))->hitungBelumDibaca((int) $account['id']);
    } catch (Throwable $error) {
        error_log('Volunova account display: ' . $error->getMessage());
        $display['unavailable'] = true; // Jika penghitungan gagal, jumlahnya belum diketahui.
    }
    return $display;
}

function accountRoleLabel(?string $role): string
{
    return ['volunteer' => 'Volunteer', 'organizer' => 'Organizer', 'admin' => 'Admin'][$role ?? ''] ?? 'Belum memilih peran';
}
