INSERT INTO users (username, full_name, email, role) VALUES
    ('admin1', 'ผู้ดูแลระบบ ทดสอบ', 'admin1@tkcprogress.example', 'admin'),
    ('support1', 'เจ้าหน้าที่ Technical Support 1', 'support1@tkcprogress.example', 'technical_support'),
    ('support2', 'เจ้าหน้าที่ Technical Support 2', 'support2@tkcprogress.example', 'technical_support');

INSERT INTO equipment (equipment_code, name, model, manufacturer, serial_number, control_number, location, status) VALUES
    ('EQ-0001', 'Digital Multimeter', 'Fluke 87V', 'Fluke', 'SN-DMM-0001', 'CTRL-0001', 'คลัง A', 'active'),
    ('EQ-0002', 'Pressure Gauge', 'PG-500', 'WIKA', 'SN-PG-0002', 'CTRL-0002', 'คลัง A', 'active'),
    ('EQ-0003', 'Torque Wrench', 'TW-100', 'Tohnichi', 'SN-TW-0003', 'CTRL-0003', 'คลัง B', 'active'),
    ('EQ-0004', 'Thermometer', 'T-200', 'Testo', 'SN-TH-0004', 'CTRL-0004', 'คลัง B', 'active'),
    ('EQ-0005', 'Caliper', 'CD-15', 'Mitutoyo', 'SN-CP-0005', 'CTRL-0005', 'คลัง C', 'active'),
    ('EQ-0006', 'Oscilloscope', 'OS-300', 'Tektronix', 'SN-OS-0006', 'CTRL-0006', 'คลัง C', 'inactive'),
    ('EQ-0007', 'Weight Scale', 'WS-50', 'Sartorius', 'SN-WS-0007', 'CTRL-0007', 'คลัง A', 'active');

INSERT INTO calibration_records (equipment_id, calibration_date, due_date, calibration_agency, certificate_no, result, notes) VALUES
    (1, '2026-01-15', '2027-01-15', 'บริษัท สอบเทียบมาตรฐาน จำกัด', 'CERT-2026-001', 'pass', NULL),
    (2, '2025-12-01', '2026-07-20', 'บริษัท สอบเทียบมาตรฐาน จำกัด', 'CERT-2025-045', 'pass', NULL),
    (3, '2025-08-10', '2026-08-10', 'ศูนย์สอบเทียบแห่งชาติ', 'CERT-2025-102', 'pass', NULL),
    (4, '2025-07-01', '2026-07-01', 'บริษัท สอบเทียบมาตรฐาน จำกัด', 'CERT-2025-088', 'conditional', 'ค่าคลาดเคลื่อนเล็กน้อย ยังใช้งานได้'),
    (5, '2026-02-20', '2027-02-20', 'ศูนย์สอบเทียบแห่งชาติ', 'CERT-2026-015', 'pass', NULL),
    (7, '2024-06-01', '2025-06-01', 'บริษัท สอบเทียบมาตรฐาน จำกัด', 'CERT-2024-060', 'pass', NULL);
