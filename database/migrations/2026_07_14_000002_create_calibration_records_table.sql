CREATE TABLE IF NOT EXISTS calibration_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT UNSIGNED NOT NULL,
    calibration_date DATE NOT NULL,
    due_date DATE NOT NULL,
    calibration_agency VARCHAR(255) NOT NULL,
    certificate_no VARCHAR(100) NULL,
    result ENUM('pass', 'fail', 'conditional') NOT NULL,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_calibration_records_equipment_id (equipment_id),
    KEY idx_calibration_records_due_date (due_date),
    CONSTRAINT fk_calibration_records_equipment
        FOREIGN KEY (equipment_id) REFERENCES equipment(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
