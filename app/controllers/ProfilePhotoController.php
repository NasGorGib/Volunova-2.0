<?php
class ProfilePhotoController
{
    private ProfilePhoto $photo;
    public function __construct(ProfilePhoto $photo) { $this->photo = $photo; }

    public function upload(int $userId, array $file, $token): array
    {
        if (!validCsrfToken($token)) return ['ok' => false, 'message' => 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'code' => 'CSRF_INVALID', 'status' => 403];
        try {
            $bytes = ProfilePhoto::normalize($file);
            $this->photo->save($userId, $bytes);
            return ['ok' => true, 'message' => 'Foto profil berhasil diperbarui.', 'photoUrl' => $this->photo->url($userId), 'status' => 200];
        } catch (InvalidArgumentException $error) {
            return ['ok' => false, 'message' => $error->getMessage(), 'code' => 'INVALID_PHOTO', 'status' => 422];
        } catch (Throwable $error) {
            error_log('Volunova photo: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'Foto profil belum dapat disimpan. Silakan coba lagi.', 'code' => 'PHOTO_FAILED', 'status' => $error->getCode() === 401 ? 401 : 500];
        }
    }
}
