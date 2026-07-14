<?php

class ImportStaging
{
    public function __construct(private PDO $pdo)
    {
    }

    public function insertRow(array $rawData, ?int $importedBy = null): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO import_staging (raw_data, row_status, imported_by) VALUES (:raw_data, :row_status, :imported_by)'
        );
        $stmt->execute([
            'raw_data' => json_encode($rawData, JSON_UNESCAPED_UNICODE),
            'row_status' => 'pending',
            'imported_by' => $importedBy,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT id, raw_data, row_status, error_message, created_at FROM import_staging ORDER BY id ASC');
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['raw_data'] = json_decode($row['raw_data'], true);
        }

        return $rows;
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM import_staging')->fetchColumn();
    }

    public function clear(): void
    {
        $this->pdo->exec('TRUNCATE TABLE import_staging');
    }
}
