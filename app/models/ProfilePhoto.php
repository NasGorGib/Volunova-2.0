<?php
require_once __DIR__ . '/User.php';

class ProfilePhoto
{
    public const MAX_BYTES = 2097152;
    private mysqli $conn;
    public function __construct(mysqli $conn) { $this->conn = $conn; }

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
        // Apply phone-camera orientation before discarding JPEG metadata.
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
        return $bytes; // Re-encoding discards original metadata and executable payloads.
    }

    public function save(int $userId, string $bytes): void
    {
        $this->conn->begin_transaction();
        try {
            if (!User::canAct(User::lockForAction($this->conn, $userId, true))) throw new RuntimeException('Sesi akun sudah berakhir.', 401);
            $statement = $this->conn->prepare('INSERT INTO user_photos (user_id,image_data) VALUES (?,?) ON DUPLICATE KEY UPDATE image_data=VALUES(image_data),version=version+1,updated_at=NOW()');
            $statement->bind_param('is', $userId, $bytes); $statement->execute();
            $this->conn->commit();
        } catch (Throwable $error) { $this->conn->rollback(); throw $error; }
    }
}
