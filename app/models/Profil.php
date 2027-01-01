<?php
/**
 * @project Volunova
 * Mengelola operasi Profil pada Volunova.
 */
class Profil
{
    public const MAX_BYTES = 2097152;
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /** Mengambil data pribadi akun, atau null bila profil belum disimpan. */
    public function lihatProfil(int $userId): ?array
    {
        $st = $this->conn->prepare('SELECT nama_lengkap, nim, universitas, jurusan, telepon, domisili FROM profiles WHERE user_id = ? LIMIT 1');
        $st->bind_param('i', $userId);
        $st->execute();
        return $st->get_result()->fetch_assoc() ?: null;
    }

    /** Memeriksa keberadaan profil yang sudah lolos validasi ketika disimpan. */
    public function cekKelengkapan(int $userId): bool
    {
        try {
            return $this->lihatProfil($userId) !== null;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function isNimTaken(string $nim, int $userId): bool
    {
        $st = $this->conn->prepare('SELECT user_id FROM profiles WHERE nim = ? AND user_id <> ? LIMIT 1');
        $st->bind_param('si', $nim, $userId);
        $st->execute();
        return $st->get_result()->num_rows > 0;
    }

    /** Menyimpan enam isian profil dan membatalkan verifikasi jika nilainya berubah. */
    public function simpanProfil(int $userId, array $d): bool
    {
        $this->conn->begin_transaction();
        try {
            if (!Akun::canAct(Akun::lockForAction($this->conn, $userId, true))) {
                throw new RuntimeException('Akun tidak aktif atau sesi telah berakhir.');
            }
            $before = $this->lihatProfil($userId);
            $changed = $before === null;
            foreach (['nama_lengkap','nim','universitas','jurusan','telepon','domisili'] as $field) {
                if (($before[$field] ?? null) !== $d[$field]) $changed = true;
            }
            $st = $this->conn->prepare(
                'INSERT INTO profiles (user_id, nama_lengkap, nim, universitas, jurusan, telepon, domisili) VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE nama_lengkap = VALUES(nama_lengkap), nim = VALUES(nim), universitas = VALUES(universitas),
                 jurusan = VALUES(jurusan), telepon = VALUES(telepon), domisili = VALUES(domisili)'
            );
            $st->bind_param('issssss', $userId, $d['nama_lengkap'], $d['nim'], $d['universitas'], $d['jurusan'], $d['telepon'], $d['domisili']);
            $st->execute();
            if ($changed) {
                $st = $this->conn->prepare('SELECT verification_status, account_version FROM users WHERE id=?');
                $st->bind_param('i', $userId); $st->execute();
                $account = $st->get_result()->fetch_assoc();
                $st = $this->conn->prepare("UPDATE users SET verification_status='unverified', verified_at=NULL, verified_by=NULL, account_version=account_version+1 WHERE id=?");
                $st->bind_param('i', $userId); $st->execute();
                VerifikasiAkun::invalidateLocked($this->conn, $userId);
                if ($account['verification_status'] === 'verified') {
                    $version = (int) $account['account_version'] + 1;
                    $token = bin2hex(random_bytes(32));
                    $hash = hash('sha256', $token);
                    $st = $this->conn->prepare("INSERT INTO account_verification_changes (user_id,actor_id,action,before_status,after_status,resulting_version,reason,operation_token,request_hash)
                        VALUES (?,?,'profile_changed','verified','unverified',?,'Profil berubah; perlu ditinjau ulang oleh Admin.',?,?)");
                    $st->bind_param('iiiss', $userId, $userId, $version, $token, $hash); $st->execute();
                    Notifikasi::buat($this->conn, $userId, 'profile-verification:' . $userId . ':' . $version,
                        'Profil perlu ditinjau ulang', 'Perubahan informasi pribadi membatalkan tanda verifikasi akun sebelumnya.', 'volunova-profile.html');
                }
            }
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            $this->conn->rollback();
            return false;
        }
    }

    public function url(int $userId): ?string
    {
        $statement = $this->conn->prepare('SELECT version FROM user_photos WHERE user_id=?');
        $statement->bind_param('i', $userId); $statement->execute();
        $row = $statement->get_result()->fetch_assoc();
        return $row ? 'foto-profil.php?v=' . (int) $row['version'] : null;
    }

    public function image(int $userId): ?string
    {
        $statement = $this->conn->prepare('SELECT image_data FROM user_photos WHERE user_id=?');
        $statement->bind_param('i', $userId); $statement->execute();
        return $statement->get_result()->fetch_assoc()['image_data'] ?? null;
    }

    public static function normalize(array $file, int $maxSide = 512): string
    {
        if (!isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Pilih foto JPG, PNG, atau WebP maksimal 2 MB. Unggahan belum berhasil.');
        }
        $path = $file['tmp_name'] ?? '';
        if (!is_string($path) || !is_uploaded_file($path)) throw new InvalidArgumentException('Berkas unggahan tidak valid.');
        $size = filesize($path);
        if (!$size || $size > self::MAX_BYTES) throw new InvalidArgumentException('Ukuran foto maksimal 2 MB.');
        $extension = strtolower(pathinfo(is_string($file['name'] ?? null) ? $file['name'] : '', PATHINFO_EXTENSION));
        $types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
        $dimensions = @getimagesize($path);
        if (!isset($types[$extension]) || $types[$extension] !== $mime || !$dimensions || ($dimensions['mime'] ?? '') !== $mime) {
            throw new InvalidArgumentException('Isi foto harus sesuai format JPG, PNG, atau WebP.');
        }
        [$width, $height] = $dimensions;
        if ($width < 1 || $height < 1 || $width > 4096 || $height > 4096 || $width * $height > 8000000) {
            throw new InvalidArgumentException('Dimensi foto maksimal 4096 piksel per sisi dan 8 juta piksel keseluruhan.');
        }
        if (!extension_loaded('gd')) throw new RuntimeException('Ekstensi GD diperlukan untuk menyimpan foto.');
        $image = @imagecreatefromstring(file_get_contents($path));
        if (!$image) throw new InvalidArgumentException('Foto rusak atau tidak dapat dibaca.');
        $ratio = min(1, $maxSide / max($width, $height));
        $output = imagecreatetruecolor(max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)));
        imagealphablending($output, false); imagesavealpha($output, true);
        imagecopyresampled($output, $image, 0, 0, 0, 0, imagesx($output), imagesy($output), $width, $height);
        // Sesuaikan orientasi foto dari kamera ponsel sebelum membuang metadata JPEG.
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $metadata = @exif_read_data($path, 'IFD0', true);
            $orientation = (int) ($metadata['IFD0']['Orientation'] ?? 1);
            $angle = [3 => 180, 5 => -90, 6 => -90, 7 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle) {
                $rotated = imagerotate($output, $angle, 0);
                if (!$rotated) throw new RuntimeException('Orientasi foto belum dapat diproses.');
                imagedestroy($output); $output = $rotated; imagesavealpha($output, true);
            }
            if (in_array($orientation, [2, 5], true)) imageflip($output, IMG_FLIP_HORIZONTAL);
            if (in_array($orientation, [4, 7], true)) imageflip($output, IMG_FLIP_VERTICAL);
        }
        ob_start(); imagepng($output, null, 6); $bytes = ob_get_clean();
        imagedestroy($image); imagedestroy($output);
        if (!is_string($bytes) || $bytes === '') throw new RuntimeException('Foto belum dapat diproses.');
        return $bytes; // Penyandian ulang membuang metadata asli dan muatan yang dapat dieksekusi.
    }

    /** Mengganti gambar profil privat dengan PNG yang telah dinormalisasi. */
    public function ubahFoto(int $userId, string $bytes): void
    {
        $this->conn->begin_transaction();
        try {
            if (!Akun::canAct(Akun::lockForAction($this->conn, $userId, true))) throw new RuntimeException('Sesi akun sudah berakhir.', 401);
            $statement = $this->conn->prepare('INSERT INTO user_photos (user_id,image_data) VALUES (?,?) ON DUPLICATE KEY UPDATE image_data=VALUES(image_data),version=version+1,updated_at=NOW()');
            $statement->bind_param('is', $userId, $bytes); $statement->execute();
            $this->conn->commit();
        } catch (Throwable $error) { $this->conn->rollback(); throw $error; }
    }
}
