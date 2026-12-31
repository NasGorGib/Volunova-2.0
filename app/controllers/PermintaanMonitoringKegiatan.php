<?php
/** Menghubungkan permintaan HTTP dengan operasi MonitoringKegiatan. */
require_once __DIR__ . '/../models/Domain.php';

function read_activity_monitoring(mysqli $conn, array $query): array
{
    $monitoringKegiatan = new MonitoringKegiatan($conn);
    try {
        return ['ok' => true, 'message' => '', 'status' => 200] + (array_key_exists('id', $query) ? $monitoringKegiatan->lihatDetail($query) : $monitoringKegiatan->pantauKegiatan($query));
    } catch (ActivityMonitoringException $error) {
        return ['ok' => false, 'message' => $error->getMessage(), 'status' => $error->getCode(),
            'code' => $error->getCode() === 404 ? 'ACTIVITY_NOT_FOUND' : 'INVALID_MONITORING_FILTER'];
    } catch (Throwable $error) {
        error_log('Volunova monitoring: ' . $error->getMessage());
        return ['ok' => false, 'message' => 'Data monitoring belum dapat dimuat. Silakan coba lagi.', 'code' => 'MONITORING_FAILED', 'status' => 500];
    }
}
