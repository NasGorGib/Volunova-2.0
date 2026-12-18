<?php
require __DIR__ . '/../config/bootstrap.php';
$d = input();
$id = is_string($d['login'] ?? null) ? trim($d['login']) : '';
$pw = is_string($d['password'] ?? null) ? $d['password'] : '';
if ($id === '' || $pw === '') out(false, 'Username/email dan kata sandi wajib diisi.', [], 422);

try {
    $conn->begin_transaction();
    $st = $conn->prepare('SELECT id, nama, password, role, account_status, session_generation FROM users WHERE nama = ? OR email = ? LIMIT 1 FOR SHARE');
    $st->bind_param('ss', $id, $id);
    $st->execute();
    $u = $st->get_result()->fetch_assoc();

    if (!$u || !password_verify($pw, $u['password'])) {
        $conn->rollback();
        out(false, 'Username/email atau kata sandi salah.', [], 401);
    }
    if ($u['account_status'] !== 'active') {
        $conn->rollback();
        out(false, 'Akun Anda dinonaktifkan. Hubungi Admin untuk informasi lebih lanjut.', ['code' => 'ACCOUNT_INACTIVE'], 403);
    }

    session_regenerate_id(true);
    $_SESSION = ['user_id' => $u['id'], 'nama' => $u['nama'], 'session_generation' => (int) $u['session_generation']];
    $conn->commit();
    out(true, 'Berhasil masuk.', ['role' => $u['role'], 'roleSelectionRequired' => $u['role'] === null]);
} catch (Throwable $e) {
    $conn->rollback();
    out(false, 'Terjadi kesalahan server.', [], 500);
}
