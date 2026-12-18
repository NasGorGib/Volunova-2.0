<?php
class RegistrationReviewController
{
    private RegistrationReview $review;

    public function __construct(RegistrationReview $review)
    {
        $this->review = $review;
    }

    public function read(int $organizerId, array $query): array
    {
        $activityId = RegistrationReview::integer($query['activity_id'] ?? null, 1);
        if ($activityId === false) {
            return $this->failure('ID kegiatan tidak valid.', 'INVALID_ACTIVITY', 422);
        }
        try {
            return ['ok' => true, 'message' => '', 'status' => 200] + $this->review->read($organizerId, $activityId, $query);
        } catch (RegistrationReviewException $error) {
            return $this->failure($error->getMessage(), $error->reason, $error->getCode());
        } catch (Throwable $error) {
            error_log('Volunova applicants: ' . $error->getMessage());
            return $this->failure('Daftar pendaftar belum dapat dimuat. Silakan coba lagi.', 'APPLICANTS_LOAD_FAILED', 500);
        }
    }

    public function decide(int $organizerId, array $data, $token): array
    {
        if (!validCsrfToken($token)) {
            return $this->failure('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.', 'CSRF_INVALID', 403);
        }
        $activityId = RegistrationReview::integer($data['activity_id'] ?? null, 1);
        $id = RegistrationReview::integer($data['registration_id'] ?? null, 1);
        $version = RegistrationReview::integer($data['review_version'] ?? null, 0);
        if ($activityId === false || $id === false || $version === false) {
            return $this->failure('ID atau versi pengajuan tidak valid. Muat ulang detail pengajuan.', 'INVALID_REVIEW', 422);
        }
        $decision = $data['decision'] ?? null;
        if (!in_array($decision, ['accepted', 'rejected'], true)) {
            return $this->failure('Keputusan pendaftaran tidak valid.', 'INVALID_DECISION', 422);
        }
        $reason = is_string($data['reason'] ?? null) ? trim($data['reason']) : null;
        try {
            $registration = $this->review->decide($organizerId, $activityId, $id, $version, $decision, $reason);
            return ['ok' => true, 'message' => $decision === 'accepted' ? 'Pendaftaran diterima. Cadangan kuota tetap satu slot.' : 'Pendaftaran ditolak. Cadangan kuota telah dilepas.',
                'registration' => $registration, 'status' => 200];
        } catch (RegistrationReviewException $error) {
            return $this->failure($error->getMessage(), $error->reason, $error->getCode());
        } catch (Throwable $error) {
            error_log('Volunova registration review: ' . $error->getMessage());
            return $this->failure('Hasil peninjauan belum dapat diproses. Kirim ulang keputusan yang sama atau muat ulang detail.', 'REVIEW_FAILED', 500);
        }
    }

    private function failure(string $message, string $code, int $status): array
    {
        return ['ok' => false, 'message' => $message, 'code' => $code, 'status' => $status];
    }
}
