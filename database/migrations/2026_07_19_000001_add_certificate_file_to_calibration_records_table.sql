ALTER TABLE calibration_records
    ADD COLUMN certificate_file VARCHAR(255) NULL AFTER certificate_no;
