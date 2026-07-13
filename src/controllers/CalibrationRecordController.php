<?php

class CalibrationRecordController
{
    public function __construct(private CalibrationRecord $model)
    {
    }

    public function index(array $query): array
    {
        $filters = [
            'equipment_id' => $query['equipment_id'] ?? null,
        ];

        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->model->findAll($filters)]];
    }

    public function show(int $id): array
    {
        $row = $this->model->find($id);

        if (!$row) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Calibration record not found']];
        }

        return ['status' => 200, 'body' => ['success' => true, 'data' => $row]];
    }

    public function store(array $input): array
    {
        $validation = $this->validate($input);
        if ($validation->fails()) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => $validation->errors()]];
        }

        if (!$this->model->equipmentExists((int) $input['equipment_id'])) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => ['equipment_id' => ['equipment_id does not exist']]]];
        }

        $id = $this->model->create($input);

        return ['status' => 201, 'body' => ['success' => true, 'data' => $this->model->find($id)]];
    }

    public function update(int $id, array $input): array
    {
        if (!$this->model->find($id)) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Calibration record not found']];
        }

        $validation = $this->validate($input);
        if ($validation->fails()) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => $validation->errors()]];
        }

        if (!$this->model->equipmentExists((int) $input['equipment_id'])) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => ['equipment_id' => ['equipment_id does not exist']]]];
        }

        $this->model->update($id, $input);

        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->model->find($id)]];
    }

    public function destroy(int $id): array
    {
        if (!$this->model->find($id)) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Calibration record not found']];
        }

        $this->model->delete($id);

        return ['status' => 200, 'body' => ['success' => true, 'data' => null]];
    }

    private function validate(array $input): Validator
    {
        return (new Validator($input))
            ->required('equipment_id')->integer('equipment_id')
            ->required('calibration_date')->date('calibration_date')
            ->required('due_date')->date('due_date')
            ->required('calibration_agency')->maxLength('calibration_agency', 255)
            ->maxLength('certificate_no', 100)
            ->required('result')->in('result', ['pass', 'fail', 'conditional']);
    }
}
