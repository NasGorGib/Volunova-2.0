<?php
class ActivityMonitoringController
{
    private ActivityMonitoring $monitoring;

    public function __construct(ActivityMonitoring $monitoring) { $this->monitoring = $monitoring; }

    public function read(array $query): array
    {
        try {
            return ['ok' => true, 'message' => '', 'status' => 200] + $this->monitoring->read($query);
        } catch (ActivityMonitoringException $error) {
            return ['ok' => false, 'message' => $error->getMessage(), 'status' => $error->getCode(),
                'code' => $error->getCode() === 404 ? 'ACTIVITY_NOT_FOUND' : 'INVALID_MONITORING_FILTER'];
        } catch (Throwable $error) {
            error_log('Volunova monitoring: ' . $error->getMessage());
            return ['ok' => false, 'message' => 'Data monitoring belum dapat dimuat. Silakan coba lagi.', 'code' => 'MONITORING_FAILED', 'status' => 500];
        }
    }
}
