<?php

class ImportController
{
    public function __construct(
        private ExcelImportService $importService,
        private ImportStaging $stagingModel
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

        foreach ($parsed['rows'] as $row) {
            $this->stagingModel->insertRow($row);
        }

        return ['status' => 201, 'body' => ['success' => true, 'data' => [
            'headers' => $parsed['headers'],
            'rows_staged' => count($parsed['rows']),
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
}
