CREATE TABLE IF NOT EXISTS import_staging (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    raw_data JSON NOT NULL,
    row_status ENUM('pending', 'valid', 'error') NOT NULL DEFAULT 'pending',
    error_message TEXT NULL,
    imported_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_import_staging_row_status (row_status),
    CONSTRAINT fk_import_staging_imported_by
        FOREIGN KEY (imported_by) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
