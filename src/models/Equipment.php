<?php

class Equipment
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findAll(array $filters = []): array
    {
        $sql = 'SELECT * FROM equipment WHERE 1=1';
        $params = [];

        if (!empty($filters['search'])) {
            $sql .= ' AND (equipment_code LIKE :search OR name LIKE :search OR control_number LIKE :search OR serial_number LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['status'])) {
            $sql .= ' AND status = :status';
            $params['status'] = $filters['status'];
        }

        $sql .= ' ORDER BY id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM equipment WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO equipment (equipment_code, name, model, manufacturer, serial_number, control_number, location, status)
            VALUES (:equipment_code, :name, :model, :manufacturer, :serial_number, :control_number, :location, :status)
        ');

        $stmt->execute([
            'equipment_code' => $data['equipment_code'],
            'name' => $data['name'],
            'model' => $data['model'] ?? null,
            'manufacturer' => $data['manufacturer'] ?? null,
            'serial_number' => $data['serial_number'] ?? null,
            'control_number' => $data['control_number'] ?? null,
            'location' => $data['location'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE equipment SET
                equipment_code = :equipment_code,
                name = :name,
                model = :model,
                manufacturer = :manufacturer,
                serial_number = :serial_number,
                control_number = :control_number,
                location = :location,
                status = :status
            WHERE id = :id
        ');

        return $stmt->execute([
            'id' => $id,
            'equipment_code' => $data['equipment_code'],
            'name' => $data['name'],
            'model' => $data['model'] ?? null,
            'manufacturer' => $data['manufacturer'] ?? null,
            'serial_number' => $data['serial_number'] ?? null,
            'control_number' => $data['control_number'] ?? null,
            'location' => $data['location'] ?? null,
            'status' => $data['status'] ?? 'active',
        ]);
    }

    public function softDelete(int $id): bool
    {
        $stmt = $this->pdo->prepare("UPDATE equipment SET status = 'disposed' WHERE id = :id");

        return $stmt->execute(['id' => $id]);
    }

    public function findByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM equipment WHERE equipment_code = :code');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM equipment WHERE equipment_code = :code';
        $params = ['code' => $code];

        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }
}
