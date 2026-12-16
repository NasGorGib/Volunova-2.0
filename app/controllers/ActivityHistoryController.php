<?php
class ActivityHistoryController
{
    private ActivityHistory $history;

    public function __construct(ActivityHistory $history)
    {
        $this->history = $history;
    }

    public function read(int $userId, array $query): array
    {
        try {
            return ['ok' => true, 'message' => '', 'status' => 200] + $this->history->read($userId, $query);
        } catch (ActivityHistoryException $error) {
            return ['ok' => false, 'message' => $error->getMessage(), 'code' => 'INVALID_HISTORY_FILTER', 'status' => $error->getCode()];
        } catch (Throwable $error) {
            error_log('Volunova activity history: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'Riwayat kegiatan belum dapat dimuat. Silakan coba lagi.', 'code' => 'HISTORY_LOAD_FAILED', 'status' => 500];
        }
    }
}
