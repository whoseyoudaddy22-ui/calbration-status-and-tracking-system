<?php

class NotificationService
{
    /** Advance-warning thresholds in days, most urgent first — confirmed with the user. */
    private const THRESHOLDS = [7, 15, 30];

    public function __construct(
        private PDO $pdo,
        private NotificationLog $notificationLog,
        private LineMessagingService $lineMessagingService
    ) {
    }

    /**
     * Finds each active equipment's current calibration cycle (latest due_date),
     * picks the single most urgent threshold that currently applies and hasn't
     * been notified yet for that cycle, sends one LINE push per equipment that
     * needs it, and logs it to notification_log.
     *
     * @return array{checked: int, notified: int, skipped: int, failed: int, details: array}
     */
    public function run(): array
    {
        $candidates = $this->findDueCandidates();

        $notified = 0;
        $skipped = 0;
        $failed = 0;
        $details = [];

        foreach ($candidates as $candidate) {
            $tier = $this->applicableThreshold($candidate['days_remaining']);

            if ($tier === null) {
                $skipped++;
                continue;
            }

            if ($this->notificationLog->alreadySent($candidate['equipment_id'], $candidate['calibration_record_id'], $tier, 'line')) {
                $skipped++;
                continue;
            }

            $message = $this->buildMessage($candidate, $tier);

            try {
                $this->lineMessagingService->pushText($message);
                $this->notificationLog->record($candidate['equipment_id'], $candidate['calibration_record_id'], $tier, 'line');
                $notified++;
                $details[] = ['equipment_code' => $candidate['equipment_code'], 'threshold_days' => $tier, 'status' => 'sent'];
            } catch (Throwable $e) {
                $failed++;
                $details[] = ['equipment_code' => $candidate['equipment_code'], 'threshold_days' => $tier, 'status' => 'failed', 'error' => $e->getMessage()];
            }
        }

        return [
            'checked' => count($candidates),
            'notified' => $notified,
            'skipped' => $skipped,
            'failed' => $failed,
            'details' => $details,
        ];
    }

    private function findDueCandidates(): array
    {
        $sql = "
            SELECT
                e.id AS equipment_id,
                e.equipment_code,
                e.name,
                (SELECT cr.id FROM calibration_records cr WHERE cr.equipment_id = e.id ORDER BY cr.due_date DESC, cr.id DESC LIMIT 1) AS calibration_record_id,
                (SELECT cr.due_date FROM calibration_records cr WHERE cr.equipment_id = e.id ORDER BY cr.due_date DESC, cr.id DESC LIMIT 1) AS due_date
            FROM equipment e
            WHERE e.status != 'disposed'
        ";

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll();

        $today = new DateTimeImmutable('today');
        $candidates = [];

        foreach ($rows as $row) {
            if ($row['due_date'] === null) {
                continue;
            }

            $dueDate = new DateTimeImmutable($row['due_date']);
            $daysRemaining = (int) $today->diff($dueDate)->format('%r%a');

            $candidates[] = [
                'equipment_id' => (int) $row['equipment_id'],
                'equipment_code' => $row['equipment_code'],
                'name' => $row['name'],
                'calibration_record_id' => (int) $row['calibration_record_id'],
                'due_date' => $row['due_date'],
                'days_remaining' => $daysRemaining,
            ];
        }

        return $candidates;
    }

    private function applicableThreshold(int $daysRemaining): ?int
    {
        if ($daysRemaining < 0) {
            return null;
        }

        foreach (self::THRESHOLDS as $threshold) {
            if ($daysRemaining <= $threshold) {
                return $threshold;
            }
        }

        return null;
    }

    private function buildMessage(array $candidate, int $tier): string
    {
        return sprintf(
            "แจ้งเตือนครบกำหนดสอบเทียบ\nเครื่องมือ: %s (%s)\nครบกำหนด: %s (อีก %d วัน)",
            $candidate['name'],
            $candidate['equipment_code'],
            $candidate['due_date'],
            $candidate['days_remaining']
        );
    }
}
