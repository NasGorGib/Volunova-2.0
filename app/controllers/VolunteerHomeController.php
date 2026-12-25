<?php
class VolunteerHomeController
{
    private Activity $activity;

    public function __construct(Activity $activity)
    {
        $this->activity = $activity;
    }

    public function handle(string $method, int $userId): void
    {
        if ($method !== 'GET') {
            header('Allow: GET');
            out(false, 'Metode permintaan tidak didukung.', ['code' => 'METHOD_NOT_ALLOWED'], 405);
        }
        try {
            $preview = $this->activity->homePreviewForUser($userId);
        } catch (Throwable $error) {
            error_log('Volunova volunteer home: ' . $error->getMessage());
            out(false, 'Kegiatan belum dapat dimuat. Silakan coba lagi.', ['code' => 'HOME_LOAD_FAILED'], 500);
        }
        out(true, '', $preview);
    }
}
