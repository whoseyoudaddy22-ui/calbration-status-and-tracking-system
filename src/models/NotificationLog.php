<?php

class NotificationLog
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * A threshold is considered already handled for the equipment's *current*
     * calibration cycle once logged against this specific calibration_record_id —
     * a new calibration event (new due date) gets a fresh calibration_record_id,
     * so the same threshold can fire again for the next cycle.
     */
    public function alreadySent(int $equipmentId, int $calibrationRecordId, int $thresholdDays, string $notifyType): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) FROM notification_log
            WHERE equipment_id = :equipment_id
              AND calibration_record_id = :calibration_record_id
              AND threshold_days = :threshold_days
              AND notify_type = :notify_type
        ');
        $stmt->execute([
            'equipment_id' => $equipmentId,
            'calibration_record_id' => $calibrationRecordId,
            'threshold_days' => $thresholdDays,
            'notify_type' => $notifyType,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function record(int $equipmentId, int $calibrationRecordId, int $thresholdDays, string $notifyType): void
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO notification_log (equipment_id, calibration_record_id, notify_type, threshold_days)
            VALUES (:equipment_id, :calibration_record_id, :notify_type, :threshold_days)
        ');
        $stmt->execute([
            'equipment_id' => $equipmentId,
            'calibration_record_id' => $calibrationRecordId,
            'notify_type' => $notifyType,
            'threshold_days' => $thresholdDays,
        ]);
    }

    public function findAll(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare('
            SELECT nl.*, e.name AS equipment_name, e.equipment_code
            FROM notification_log nl
            JOIN equipment e ON e.id = nl.equipment_id
            ORDER BY nl.sent_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
