<?php

class ImportController
{
    public function __construct(
        private ExcelImportService $importService,
        private ImportMappingService $mappingService,
        private ImportStaging $stagingModel,
        private Equipment $equipmentModel,
        private CalibrationRecord $calibrationRecordModel
    ) {
    }

    public function upload(array $files): array
    {
        if (!isset($files['file']) || $files['file']['error'] !== UPLOAD_ERR_OK) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => 'No valid file uploaded']];
        }

        $file = $files['file'];

        try {
            $parsed = $this->importService->readRawRows($file['tmp_name'], $file['name']);
        } catch (InvalidArgumentException $e) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => $e->getMessage()]];
        } catch (Throwable $e) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => 'Could not read file: ' . $e->getMessage()]];
        }

        if (count($parsed['rows']) === 0) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => 'File contains no data rows']];
        }

        $validCount = 0;
        $errorCount = 0;

        foreach ($parsed['rows'] as $row) {
            $mapped = $this->mappingService->mapRow($row);
            $errors = $this->mappingService->validate($mapped);

            if (count($errors) > 0) {
                $this->stagingModel->insertRow($row, 'error', implode('; ', $errors));
                $errorCount++;
            } else {
                $this->stagingModel->insertRow($row, 'valid');
                $validCount++;
            }
        }

        return ['status' => 201, 'body' => ['success' => true, 'data' => [
            'headers' => $parsed['headers'],
            'rows_staged' => count($parsed['rows']),
            'valid' => $validCount,
            'invalid' => $errorCount,
        ]]];
    }

    public function staging(): array
    {
        return ['status' => 200, 'body' => ['success' => true, 'data' => [
            'total' => $this->stagingModel->countAll(),
            'rows' => $this->stagingModel->findAll(),
        ]]];
    }

    public function clearStaging(): array
    {
        $this->stagingModel->clear();

        return ['status' => 200, 'body' => ['success' => true, 'data' => null]];
    }

    public function commit(): array
    {
        $validRows = $this->stagingModel->findByStatus('valid');

        if (count($validRows) === 0) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => 'No valid staged rows to import']];
        }

        $imported = 0;
        $failed = 0;

        foreach ($validRows as $row) {
            $mapped = $this->mappingService->mapRow($row['raw_data']);

            try {
                $equipment = $this->equipmentModel->findByCode($mapped['equipment_code']);
                $equipmentId = $equipment
                    ? $equipment['id']
                    : $this->equipmentModel->create([
                        'equipment_code' => $mapped['equipment_code'],
                        'name' => $mapped['name'],
                        'model' => $mapped['model'],
                        'manufacturer' => $mapped['manufacturer'],
                        'serial_number' => $mapped['serial_number'],
                        'control_number' => $mapped['control_number'],
                    ]);

                $this->calibrationRecordModel->create([
                    'equipment_id' => $equipmentId,
                    'calibration_date' => $mapped['calibration_date'],
                    'due_date' => $mapped['due_date'],
                    'calibration_agency' => $mapped['calibration_agency'],
                    'certificate_no' => $mapped['certificate_no'],
                    'result' => $mapped['result'],
                ]);

                $this->stagingModel->delete($row['id']);
                $imported++;
            } catch (Throwable $e) {
                $this->stagingModel->markError($row['id'], 'Import failed: ' . $e->getMessage());
                $failed++;
            }
        }

        return ['status' => 200, 'body' => ['success' => true, 'data' => [
            'imported' => $imported,
            'failed' => $failed,
        ]]];
    }
}
