<?php
class OrganizerHomeController
{
    private OrganizerHome $home;

    public function __construct(OrganizerHome $home)
    {
        $this->home = $home;
    }

    public function read(int $organizerId, array $query): array
    {
        $filter = $query['filter'] ?? 'all';
        if (!in_array($filter, OrganizerHome::FILTERS, true)) {
            return ['ok' => false, 'message' => 'Pilih filter publikasi yang valid.',
                'code' => 'INVALID_ORGANIZER_FILTER', 'status' => 422];
        }
        try {
            return ['ok' => true, 'message' => '', 'status' => 200] + $this->home->read($organizerId, $filter);
        } catch (Throwable $error) {
            error_log('Volunova organizer home: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'Kegiatan Anda belum dapat dimuat. Silakan coba lagi.',
                'code' => 'ORGANIZER_HOME_FAILED', 'status' => 500];
        }
    }
}
