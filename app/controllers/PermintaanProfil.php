<?php
/** Menghubungkan permintaan HTTP dengan operasi Profil. */
require_once __DIR__ . '/../models/Domain.php';

function handle_profile(mysqli $conn, string $method, array $data): void
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!$userId) {
        out(false, 'Silakan login terlebih dahulu.', [], 401);
    }
    try {
        if ($method === 'POST') {
            update_profile($conn, (int) $userId, $data);
        }
        show_profile($conn, (int) $userId);
    } catch (Throwable $e) {
        out(false, 'Terjadi kesalahan server.', [], 500);
    }
}

function show_profile(mysqli $conn, int $userId): void
{
    $profil = new Profil($conn);
    $acc = (new Akun($conn))->findById($userId);
    $profile = $profil->lihatProfil($userId);
    out(true, '', [
        'account'  => ['username' => $acc['nama'] ?? '', 'email' => $acc['email'] ?? '',
            'verification_status' => $acc['verification_status'], 'verified_at' => $acc['verified_at'],
            'photoUrl' => $profil->url($userId)],
        'profile'  => $profile,
        'complete' => $profile !== null,
    ]);
}

function update_profile(mysqli $conn, int $userId, array $data): void
{
    $profil = new Profil($conn);
    $d = [];
    foreach (['nama_lengkap', 'nim', 'universitas', 'jurusan', 'telepon', 'domisili'] as $k) {
        $d[$k] = is_string($data[$k] ?? null) ? trim($data[$k]) : '';
    }

    $errors = validate_profile($d);
    if ($errors) {
        out(false, 'Data profil belum valid. Periksa kolom yang ditandai.', ['errors' => $errors], 422);
    }
    if ($profil->isNimTaken($d['nim'], $userId)) {
        out(false, 'NIM sudah dipakai akun lain.', ['errors' => ['nim' => 'NIM sudah dipakai akun lain.']], 409);
    }
    if (!$profil->simpanProfil($userId, $d)) {
        out(false, 'Gagal menyimpan profil.', [], 500);
    }
    $account = (new Akun($conn))->findById($userId);
    out(true, 'Profil berhasil disimpan.', ['profile' => $d, 'complete' => true,
        'verification_status' => $account['verification_status'], 'verified_at' => $account['verified_at']]);
}

function validate_profile(array $d): array
{
    $e = [];
    if ($d['nama_lengkap'] === '') {
        $e['nama_lengkap'] = 'Nama lengkap wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z .\'\-]{3,50}$/', $d['nama_lengkap'])) {
        $e['nama_lengkap'] = 'Nama lengkap 3-50 karakter dan hanya berisi huruf, spasi, titik, apostrof, atau tanda hubung.';
    }
    if ($d['nim'] === '') {
        $e['nim'] = 'NIM wajib diisi.';
    } elseif (!preg_match('/^[0-9]{8,15}$/', $d['nim'])) {
        $e['nim'] = 'NIM harus berupa 8-15 angka.';
    }
    foreach (['universitas' => 'Universitas', 'jurusan' => 'Jurusan'] as $k => $label) {
        $len = len_profile($d[$k]);
        if ($len === 0) {
            $e[$k] = $label . ' wajib diisi.';
        } elseif ($len < 3 || $len > 60) {
            $e[$k] = $label . ' harus 3-60 karakter.';
        }
    }
    if ($d['telepon'] === '') {
        $e['telepon'] = 'Nomor telepon wajib diisi.';
    } elseif (!preg_match('/^08[0-9]{8,11}$/', $d['telepon'])) {
        $e['telepon'] = 'Nomor telepon harus diawali 08 dan terdiri dari 10-13 angka.';
    }
    $len = len_profile($d['domisili']);
    if ($len === 0) {
        $e['domisili'] = 'Domisili wajib diisi.';
    } elseif ($len < 3 || $len > 50) {
        $e['domisili'] = 'Domisili harus 3-50 karakter.';
    }
    return $e;
}

function len_profile(string $s): int
{
    $n = preg_match_all('/./su', $s);
    return $n === false ? strlen($s) : $n;
}

function upload_profile_photo(mysqli $conn, int $userId, array $file, $token): array
{
    $profil = new Profil($conn);
    if (!validCsrfToken($token)) return ['ok' => false, 'message' => 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'code' => 'CSRF_INVALID', 'status' => 403];
    try {
        $bytes = Profil::normalize($file);
        $profil->ubahFoto($userId, $bytes);
        return ['ok' => true, 'message' => 'Foto profil berhasil diperbarui.', 'photoUrl' => $profil->url($userId), 'status' => 200];
    } catch (InvalidArgumentException $error) {
        return ['ok' => false, 'message' => $error->getMessage(), 'code' => 'INVALID_PHOTO', 'status' => 422];
    } catch (Throwable $error) {
        error_log('Volunova photo: ' . $error->getMessage());
        return ['ok' => false, 'message' => 'Foto profil belum dapat disimpan. Silakan coba lagi.', 'code' => 'PHOTO_FAILED', 'status' => $error->getCode() === 401 ? 401 : 500];
    }
}
