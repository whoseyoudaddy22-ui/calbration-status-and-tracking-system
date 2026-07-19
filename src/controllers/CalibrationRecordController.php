<?php

class CalibrationRecordController
{
    public function __construct(private CalibrationRecord $model, private CertificateStorageService $certificateStorage)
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
        $row = $this->model->find($id);
        if (!$row) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Calibration record not found']];
        }

        $this->certificateStorage->delete($row['certificate_file']);
        $this->model->delete($id);

        return ['status' => 200, 'body' => ['success' => true, 'data' => null]];
    }

    public function uploadCertificate(int $id, array $files): array
    {
        $row = $this->model->find($id);
        if (!$row) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Calibration record not found']];
        }

        if (!isset($files['certificate'])) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => 'No file uploaded (field name must be "certificate")']];
        }

        try {
            $storedName = $this->certificateStorage->save($files['certificate']);
        } catch (InvalidArgumentException $e) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => $e->getMessage()]];
        }

        $this->certificateStorage->delete($row['certificate_file']);
        $this->model->setCertificateFile($id, $storedName);

        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->model->find($id)]];
    }

    public function deleteCertificate(int $id): array
    {
        $row = $this->model->find($id);
        if (!$row) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Calibration record not found']];
        }

        $this->certificateStorage->delete($row['certificate_file']);
        $this->model->setCertificateFile($id, null);

        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->model->find($id)]];
    }

    /**
     * Streams the file directly and exits on success; returns an error
     * array (routed through the normal JSON responder) only on failure.
     */
    public function streamCertificate(int $id): ?array
    {
        $row = $this->model->find($id);
        if (!$row || empty($row['certificate_file'])) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'No certificate attached']];
        }

        $path = $this->certificateStorage->path($row['certificate_file']);
        if (!is_file($path)) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'Certificate file is missing on disk']];
        }

        header('Content-Type: ' . $this->certificateStorage->mimeType($row['certificate_file']));
        header('Content-Disposition: inline; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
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
