<?php

/**
 * Fixed column mapping for the Excel/CSV import feature, confirmed with the
 * user against the real certificate layout (see database/seeds/calibration_import_mockup.xlsx):
 *   Control Number       -> equipment.equipment_code + equipment.control_number
 *   Description of Equipment -> equipment.name
 *   Model Number         -> equipment.model
 *   Maker                -> equipment.manufacturer
 *   Serial Number        -> equipment.serial_number
 *   Calibration Date     -> calibration_records.calibration_date
 *   Due Date             -> calibration_records.due_date
 *   Calibration Vendor   -> calibration_records.calibration_agency
 *   Certificate Number   -> calibration_records.certificate_no
 *   Calibration Result   -> calibration_records.result
 *   Report No.           -> not stored
 */
class ImportMappingService
{
    private const VALID_RESULTS = ['pass', 'fail', 'conditional'];

    public function mapRow(array $raw): array
    {
        return [
            'equipment_code' => trim((string) ($raw['Control Number'] ?? '')),
            'control_number' => trim((string) ($raw['Control Number'] ?? '')),
            'name' => trim((string) ($raw['Description of Equipment'] ?? '')),
            'model' => $this->nullableTrim($raw['Model Number'] ?? null),
            'manufacturer' => $this->nullableTrim($raw['Maker'] ?? null),
            'serial_number' => $this->nullableTrim($raw['Serial Number'] ?? null),
            'calibration_date' => trim((string) ($raw['Calibration Date'] ?? '')),
            'due_date' => trim((string) ($raw['Due Date'] ?? '')),
            'calibration_agency' => trim((string) ($raw['Calibration Vendor'] ?? '')),
            'certificate_no' => $this->nullableTrim($raw['Certificate Number'] ?? null),
            'result' => strtolower(trim((string) ($raw['Calibration Result'] ?? ''))),
        ];
    }

    /**
     * @return string[] validation error messages, empty when the row is valid
     */
    public function validate(array $mapped): array
    {
        $errors = [];

        if ($mapped['control_number'] === '') {
            $errors[] = 'Control Number is required';
        } elseif (mb_strlen($mapped['control_number']) > 100) {
            $errors[] = 'Control Number must be at most 100 characters';
        }

        if ($mapped['name'] === '') {
            $errors[] = 'Description of Equipment is required';
        } elseif (mb_strlen($mapped['name']) > 255) {
            $errors[] = 'Description of Equipment must be at most 255 characters';
        }

        if ($mapped['model'] !== null && mb_strlen($mapped['model']) > 100) {
            $errors[] = 'Model Number must be at most 100 characters';
        }

        if ($mapped['manufacturer'] !== null && mb_strlen($mapped['manufacturer']) > 100) {
            $errors[] = 'Maker must be at most 100 characters';
        }

        if ($mapped['serial_number'] !== null && mb_strlen($mapped['serial_number']) > 100) {
            $errors[] = 'Serial Number must be at most 100 characters';
        }

        if (!$this->isValidDate($mapped['calibration_date'])) {
            $errors[] = 'Calibration Date must be a valid date (YYYY-MM-DD)';
        }

        if (!$this->isValidDate($mapped['due_date'])) {
            $errors[] = 'Due Date must be a valid date (YYYY-MM-DD)';
        }

        if ($mapped['calibration_agency'] === '') {
            $errors[] = 'Calibration Vendor is required';
        } elseif (mb_strlen($mapped['calibration_agency']) > 255) {
            $errors[] = 'Calibration Vendor must be at most 255 characters';
        }

        if ($mapped['certificate_no'] !== null && mb_strlen($mapped['certificate_no']) > 100) {
            $errors[] = 'Certificate Number must be at most 100 characters';
        }

        if (!in_array($mapped['result'], self::VALID_RESULTS, true)) {
            $errors[] = 'Calibration Result must be Pass, Fail, or Conditional';
        }

        return $errors;
    }

    private function nullableTrim(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function isValidDate(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        $date = DateTime::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
