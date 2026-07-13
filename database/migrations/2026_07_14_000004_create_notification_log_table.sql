CREATE TABLE IF NOT EXISTS notification_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT UNSIGNED NOT NULL,
    calibration_record_id INT UNSIGNED NULL,
    notify_type ENUM('dashboard', 'line') NOT NULL,
    threshold_days INT UNSIGNED NOT NULL,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notification_log_equipment_id (equipment_id),
    KEY idx_notification_log_calibration_record_id (calibration_record_id),
    CONSTRAINT fk_notification_log_equipment
        FOREIGN KEY (equipment_id) REFERENCES equipment(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_notification_log_calibration_record
        FOREIGN KEY (calibration_record_id) REFERENCES calibration_records(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
