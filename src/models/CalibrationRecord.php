<?php

class CalibrationRecord
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findAll(array $filters = []): array
    {
        $sql = 'SELECT * FROM calibration_records WHERE 1=1';
        $params = [];

        if (!empty($filters['equipment_id'])) {
            $sql .= ' AND equipment_id = :equipment_id';
            $params['equipment_id'] = $filters['equipment_id'];
        }

        $sql .= ' ORDER BY due_date ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM calibration_records WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function equipmentExists(int $equipmentId): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM equipment WHERE id = :id');
        $stmt->execute(['id' => $equipmentId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO calibration_records (equipment_id, calibration_date, due_date, calibration_agency, certificate_no, result, notes)
            VALUES (:equipment_id, :calibration_date, :due_date, :calibration_agency, :certificate_no, :result, :notes)
        ');

        $stmt->execute([
            'equipment_id' => $data['equipment_id'],
            'calibration_date' => $data['calibration_date'],
            'due_date' => $data['due_date'],
            'calibration_agency' => $data['calibration_agency'],
            'certificate_no' => $data['certificate_no'] ?? null,
            'result' => $data['result'],
            'notes' => $data['notes'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE calibration_records SET
                equipment_id = :equipment_id,
                calibration_date = :calibration_date,
                due_date = :due_date,
                calibration_agency = :calibration_agency,
                certificate_no = :certificate_no,
                result = :result,
                notes = :notes
            WHERE id = :id
        ');

        return $stmt->execute([
            'id' => $id,
            'equipment_id' => $data['equipment_id'],
            'calibration_date' => $data['calibration_date'],
            'due_date' => $data['due_date'],
            'calibration_agency' => $data['calibration_agency'],
            'certificate_no' => $data['certificate_no'] ?? null,
            'result' => $data['result'],
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM calibration_records WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }

    public function setCertificateFile(int $id, ?string $storedName): void
    {
        $stmt = $this->pdo->prepare('UPDATE calibration_records SET certificate_file = :certificate_file WHERE id = :id');
        $stmt->execute(['id' => $id, 'certificate_file' => $storedName]);
    }
}
