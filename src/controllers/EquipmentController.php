<?php

class EquipmentController
{
    public function __construct(private Equipment $model)
    {
    }

    public function index(array $query): array
    {
        $filters = [
            'search' => $query['search'] ?? null,
            'status' => $query['status'] ?? null,
        ];

        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->model->findAll($filters)]];
    }

    public function show(int $id): array
    {
        $row = $this->model->find($id);

        if (!$row) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Equipment not found']];
        }

        return ['status' => 200, 'body' => ['success' => true, 'data' => $row]];
    }

    public function store(array $input): array
    {
        $validation = $this->validate($input);
        if ($validation->fails()) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => $validation->errors()]];
        }

        if ($this->model->codeExists($input['equipment_code'])) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => ['equipment_code' => ['equipment_code already exists']]]];
        }

        $id = $this->model->create($input);

        return ['status' => 201, 'body' => ['success' => true, 'data' => $this->model->find($id)]];
    }

    public function update(int $id, array $input): array
    {
        if (!$this->model->find($id)) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Equipment not found']];
        }

        $validation = $this->validate($input);
        if ($validation->fails()) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => $validation->errors()]];
        }

        if ($this->model->codeExists($input['equipment_code'], $id)) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => ['equipment_code' => ['equipment_code already exists']]]];
        }

        $this->model->update($id, $input);

        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->model->find($id)]];
    }

    public function destroy(int $id): array
    {
        if (!$this->model->find($id)) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Equipment not found']];
        }

        $this->model->softDelete($id);

        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->model->find($id)]];
    }

    private function validate(array $input): Validator
    {
        return (new Validator($input))
            ->required('equipment_code')->maxLength('equipment_code', 50)
            ->required('name')->maxLength('name', 255)
            ->maxLength('model', 100)
            ->maxLength('manufacturer', 100)
            ->maxLength('serial_number', 100)
            ->maxLength('control_number', 100)
            ->maxLength('location', 255)
            ->in('status', ['active', 'inactive', 'disposed']);
    }
}
