<?php

class ImportStaging
{
    public function __construct(private PDO $pdo)
    {
    }

    public function insertRow(array $rawData, string $rowStatus = 'pending', ?string $errorMessage = null, ?int $importedBy = null): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO import_staging (raw_data, row_status, error_message, imported_by) VALUES (:raw_data, :row_status, :error_message, :imported_by)'
        );
        $stmt->execute([
            'raw_data' => json_encode($rawData, JSON_UNESCAPED_UNICODE),
            'row_status' => $rowStatus,
            'error_message' => $errorMessage,
            'imported_by' => $importedBy,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findByStatus(string $status): array
    {
        $stmt = $this->pdo->prepare('SELECT id, raw_data FROM import_staging WHERE row_status = :status ORDER BY id ASC');
        $stmt->execute(['status' => $status]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['raw_data'] = json_decode($row['raw_data'], true);
        }

        return $rows;
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM import_staging WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function markError(int $id, string $errorMessage): void
    {
        $stmt = $this->pdo->prepare("UPDATE import_staging SET row_status = 'error', error_message = :error_message WHERE id = :id");
        $stmt->execute(['id' => $id, 'error_message' => $errorMessage]);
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
