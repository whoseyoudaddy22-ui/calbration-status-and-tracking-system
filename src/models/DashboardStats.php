<?php

class DashboardStats
{
    /**
     * Fixed "due soon" window for the overview chart only — independent of the
     * configurable alert threshold that Module 6 (notifications) will introduce.
     */
    private const DUE_SOON_DAYS = 30;

    public function __construct(private PDO $pdo)
    {
    }

    public function equipmentByStatus(): array
    {
        $stmt = $this->pdo->query('SELECT status, COUNT(*) AS total FROM equipment GROUP BY status');

        return $stmt->fetchAll();
    }

    public function calibrationResultBreakdown(): array
    {
        $stmt = $this->pdo->query('SELECT result, COUNT(*) AS total FROM calibration_records GROUP BY result');

        return $stmt->fetchAll();
    }

    public function calibrationDueBreakdown(): array
    {
        $sql = "
            SELECT
                e.id,
                latest.due_date
            FROM equipment e
            LEFT JOIN (
                SELECT equipment_id, MAX(due_date) AS due_date
                FROM calibration_records
                GROUP BY equipment_id
            ) latest ON latest.equipment_id = e.id
            WHERE e.status != 'disposed'
        ";

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll();

        $counts = ['ok' => 0, 'due_soon' => 0, 'overdue' => 0, 'no_record' => 0];
        $today = new DateTimeImmutable('today');
        $dueSoonCutoff = $today->modify('+' . self::DUE_SOON_DAYS . ' days');

        foreach ($rows as $row) {
            if ($row['due_date'] === null) {
                $counts['no_record']++;
                continue;
            }

            $dueDate = new DateTimeImmutable($row['due_date']);

            if ($dueDate < $today) {
                $counts['overdue']++;
            } elseif ($dueDate <= $dueSoonCutoff) {
                $counts['due_soon']++;
            } else {
                $counts['ok']++;
            }
        }

        return $counts;
    }

    /**
     * Equipment needing attention (due soon or overdue) for the in-app dashboard
     * alert list — independent of the LINE push job's own notification_log dedup.
     */
    public function dueList(): array
    {
        $sql = "
            SELECT
                e.id AS equipment_id,
                e.equipment_code,
                e.name,
                (SELECT cr.due_date FROM calibration_records cr WHERE cr.equipment_id = e.id ORDER BY cr.due_date DESC, cr.id DESC LIMIT 1) AS due_date
            FROM equipment e
            WHERE e.status != 'disposed'
        ";

        $stmt = $this->pdo->query($sql);
        $rows = $stmt->fetchAll();

        $today = new DateTimeImmutable('today');
        $dueSoonCutoff = $today->modify('+' . self::DUE_SOON_DAYS . ' days');
        $result = [];

        foreach ($rows as $row) {
            if ($row['due_date'] === null) {
                continue;
            }

            $dueDate = new DateTimeImmutable($row['due_date']);
            if ($dueDate > $dueSoonCutoff) {
                continue;
            }

            $result[] = [
                'equipment_code' => $row['equipment_code'],
                'name' => $row['name'],
                'due_date' => $row['due_date'],
                'days_remaining' => (int) $today->diff($dueDate)->format('%r%a'),
                'status' => $dueDate < $today ? 'overdue' : 'due_soon',
            ];
        }

        usort($result, static fn ($a, $b) => $a['days_remaining'] <=> $b['days_remaining']);

        return $result;
    }

    public function totals(): array
    {
        return [
            'equipment' => (int) $this->pdo->query('SELECT COUNT(*) FROM equipment')->fetchColumn(),
            'calibration_records' => (int) $this->pdo->query('SELECT COUNT(*) FROM calibration_records')->fetchColumn(),
        ];
    }
}
