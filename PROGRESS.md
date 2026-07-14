# PROGRESS.md

บันทึกความคืบหน้าแต่ละ session ของโปรเจกต์ Calibration Status Display & Tracking System

---

## [2026-07-13] Module 0 — Environment Setup & Repo Init
สถานะ: ผ่าน
สิ่งที่ทำ:
- ตรวจเครื่องจริงรอบแรก พบว่าไม่มี XAMPP, Laragon, PHP, Composer, MySQL/MariaDB บนเครื่อง (มีเฉพาะ Git 2.55.0.windows.2) ตามกติกาข้อ 1 จึงหยุดถามผู้ใช้ก่อนติดตั้งอะไร
- ผู้ใช้เลือกให้ติดตั้ง XAMPP — พยายามดาวน์โหลด XAMPP 8.2.12 (Windows x64) ผ่านสคริปต์ (curl/PowerShell) แต่ถูก Cloudflare bot-detection ของ SourceForge บล็อก และ Claude in Chrome extension ยังไม่ได้ติดตั้งบนเครื่องนี้เพื่อดาวน์โหลดผ่านเบราว์เซอร์จริงแทน จึงให้ผู้ใช้ดาวน์โหลด/ติดตั้ง XAMPP ด้วยตนเองจาก https://www.apachefriends.org/download.html
- สร้างโครงสร้างโฟลเดอร์ครบตามหัวข้อ 3: `public/`, `src/controllers/`, `src/models/`, `src/services/`, `src/views/`, `database/migrations/`, `database/seeds/`, `config/`, `.claude/skills/`
- สร้าง `.gitignore` ครอบคลุม `vendor/`, `.env`, `node_modules/`, config ลับ, log/cache
- สร้าง `.env.example` (placeholder) สำหรับ DB_HOST, DB_NAME, DB_USER, DB_PASSWORD, LINE_CHANNEL_ACCESS_TOKEN
- สร้าง Skills เฉพาะโปรเจกต์ครบ 5 ตัวใน `.claude/skills/`: db-schema-convention, excel-import-rules, line-messaging-integration, dashboard-chart-style, git-commit-convention
- `git init` (local) และ commit ครั้งแรก
- ผู้ใช้ติดตั้ง XAMPP เสร็จเอง → ตรวจเวอร์ชันจริง: Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32 (ติดตั้งที่ `C:\xampp`)
- ติดตั้ง Composer 2.10.2 ให้ (ดาวน์โหลด Composer-Setup.exe จาก getcomposer.org ติดตั้งแบบ silent) และเพิ่ม `C:\xampp\php` เข้า System PATH เพื่อให้ `php`/`composer` เรียกใช้ได้ทุก terminal
- อัปเดตตารางหัวข้อ 2 (Tech Stack) ใน CLAUDE.md ให้ตรงกับเวอร์ชันจริงที่ตรวจพบ
Commit: chore: initial project scaffold (ดู hash จริงจากคำสั่ง `git log`) + commit เพิ่มเติมสำหรับอัปเดต Tech Stack
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้:
- มีหน้า Login หรือไม่ → รอถามที่จุดหยุดทดสอบ 70% (หลัง Module 4)
- Threshold วันแจ้งเตือนล่วงหน้า → รอถามก่อนเริ่ม Module 6
- Column mapping ของไฟล์ Excel/CSV ที่จะ import จริง → รอถามก่อนเริ่ม Module 4
- เวลาที่พร้อมผูก remote GitHub → รอถามก่อน Module 8
- หมายเหตุ: พบโฟลเดอร์ `calibration-tracking-system` แยกต่างหากบน Desktop ของผู้ใช้ ไม่ได้แตะต้อง เพราะ root โปรเจกต์นี้คือ `Calibration _system` เท่านั้น

---

## [2026-07-14] Module 1 — Database Design
สถานะ: ผ่าน
สิ่งที่ทำ:
- ออกแบบ schema 5 ตารางตามหัวข้อ 4 ของ CLAUDE.md: `equipment`, `calibration_records`, `users` (มี field `role` enum รองรับ admin/technical_support/auditor/visitor), `notification_log`, `import_staging` (เก็บ raw_data เป็น JSON เพื่อรองรับ column mapping ที่ยังไม่ตัดสินใจใน Module 4)
- เขียน migration แยกไฟล์ต่อตารางที่ `database/migrations/` (naming แบบ `YYYY_MM_DD_HHMMSS_description.sql` ตาม db-schema-convention skill) ใช้ `CREATE TABLE IF NOT EXISTS`, FK constraints, index บนคอลัมน์ที่ query บ่อย (due_date, row_status)
- เขียน seed ข้อมูลทดสอบที่ `database/seeds/seed_test_data.sql` (users 3 คน, equipment 7 รายการ, calibration_records 6 รายการ — คละวันครบกำหนดทั้งใกล้ครบ/เกินกำหนด/ยังไม่ถึง เพื่อทดสอบ dashboard ในอนาคต)
- สร้าง `config/database.php` (PDO connection + parse `.env` แบบไม่ใช้ library ภายนอก) และสคริปต์ `database/migrate.php` (สร้าง database อัตโนมัติถ้ายังไม่มี, track migration ที่ apply แล้วในตาราง `schema_migrations`, idempotent) และ `database/seed.php`
- สร้าง `.env` จริงในเครื่อง (ไม่ commit, อยู่ใน .gitignore) ชี้ไปที่ MariaDB local (root, ไม่มีรหัสผ่าน ตามค่า default ของ XAMPP)
- ทดสอบจริง: รัน `php database/migrate.php` สร้างตารางครบ 5 ตาราง + `schema_migrations`, รันซ้ำแล้ว skip ทุก migration (ยืนยัน idempotent), รัน `php database/seed.php` ได้ users=3, equipment=7, calibration_records=6, ตรวจ FK constraint ทำงานถูกต้อง
Commit: feat: database schema and migrations (ดู hash จริงจากคำสั่ง `git log`)
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้:
- มีหน้า Login หรือไม่ → รอถามที่จุดหยุดทดสอบ 70% (หลัง Module 4) — ตาราง `users` ยังไม่มี field password/auth เพราะรอผลตัดสินใจนี้
- Threshold วันแจ้งเตือนล่วงหน้า → รอถามก่อนเริ่ม Module 6 (ตาราง `notification_log` มี field `threshold_days` รองรับไว้แล้วแต่ยังไม่ fix ค่า)
- Column mapping ของไฟล์ Excel/CSV ที่จะ import จริง → รอถามก่อนเริ่ม Module 4
- เวลาที่พร้อมผูก remote GitHub → รอถามก่อน Module 8

---

## [2026-07-14] Module 2 — Backend Core (CRUD API)
สถานะ: ผ่าน
สิ่งที่ทำ:
- เขียน `src/services/Validator.php` — fluent validator (required, maxLength, in, date, integer) reuse ได้ทั้งสอง controller
- เขียน model `src/models/Equipment.php` (findAll พร้อม search/status filter, find, create, update, softDelete ผ่าน status=disposed ไม่ hard delete, codeExists กันรหัสซ้ำ) และ `src/models/CalibrationRecord.php` (findAll พร้อม filter by equipment_id, find, create, update, delete, equipmentExists กัน FK ผิด) — ทุก query ผ่าน PDO prepared statement
- เขียน controller `src/controllers/EquipmentController.php` และ `src/controllers/CalibrationRecordController.php` — validate input ก่อนเรียก model ทุกครั้ง ตอบกลับ JSON รูปแบบเดียวกัน `{success, data|error}` พร้อม HTTP status code ที่เหมาะสม (200/201/400/404/405)
- เขียน router เบาๆ ที่ `public/index.php` (ไม่ใช้ framework) แมป method+path เป็น REST endpoint: `/api/equipment` และ `/api/calibration-records` (GET list/detail, POST, PUT, DELETE) จับ Throwable ที่ระดับบนสุดตอบ 500 โดยไม่ dump stack trace
- ทดสอบจริงด้วย PHP built-in server (`php -S localhost:8000 -t public public/index.php`) + curl ครบทุก endpoint: GET list/filter (search, status, equipment_id), GET by id (รวม 404), POST สร้างสำเร็จ, POST validation reject (required field ขาด, enum ผิด, รหัสซ้ำ, equipment_id ไม่มีจริง, รูปแบบวันที่ผิด), PUT update, DELETE (soft delete สำหรับ equipment / hard delete สำหรับ calibration_records) — ผ่านทุกกรณี แล้วลบข้อมูลทดสอบออก ยืนยันจำนวนแถวกลับเป็นค่าเดิมจาก seed (equipment=7, calibration_records=6)
Commit: feat: core CRUD API (ดู hash จริงจากคำสั่ง `git log`)
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้:
- มีหน้า Login หรือไม่ → รอถามที่จุดหยุดทดสอบ 70% (หลัง Module 4) — API ตอนนี้ยังไม่มี authentication/authorization layer เพราะรอผลตัดสินใจนี้
- Threshold วันแจ้งเตือนล่วงหน้า → รอถามก่อนเริ่ม Module 6
- Column mapping ของไฟล์ Excel/CSV ที่จะ import จริง → รอถามก่อนเริ่ม Module 4
- เวลาที่พร้อมผูก remote GitHub → รอถามก่อน Module 8

---

## [2026-07-14] Module 3 — Frontend หลัก
สถานะ: ผ่าน
สิ่งที่ทำ:
- สร้าง `public/assets/css/style.css` — สไตล์กลางใช้ร่วมทุกหน้า (สี badge ตามสถานะ equipment และผลสอบเทียบ, ฟอร์ม, ตาราง)
- สร้าง `public/assets/js/api.js` — helper เรียก `fetch()` แบบเดียวกันทุกหน้า (GET/POST/PUT/DELETE) พร้อม parse error response
- สร้างหน้า `equipment-list.html` (+ `equipment-list.js`) — ตารางรายการเครื่องมือ ค้นหา + filter สถานะ เรียก `GET /api/equipment`
- สร้างหน้า `equipment-detail.html` (+ `equipment-detail.js`) — แสดงรายละเอียด equipment ตัวเดียว, แสดง/เพิ่ม/แก้ไข/ลบประวัติการสอบเทียบผ่านฟอร์ม inline ในหน้าเดียวกัน
- สร้างหน้า `equipment-form.html` (+ `equipment-form.js`) — ฟอร์มเดียวใช้ทั้งเพิ่มใหม่ (POST) และแก้ไข (PUT ผ่าน query param `?id=`) พร้อมแสดง field error จาก server validation
- แก้ `public/index.php` เพิ่มเงื่อนไขให้ PHP built-in server (`cli-server`) คืนค่า `false` เมื่อ path ที่ขอเป็นไฟล์ static ที่มีอยู่จริงและไม่ใช่ `/api/*` เพื่อให้เสิร์ฟ HTML/CSS/JS ได้ถูกต้อง (ไม่งั้น router จะ intercept ทุก request รวมถึงไฟล์ static)
- ทดสอบ: JS ทุกไฟล์ผ่าน `node --check` (syntax valid), ทดสอบ data flow ผ่าน curl จำลองการเรียก API แบบเดียวกับหน้าเว็บ, และ **ผู้ใช้เปิดผ่านเบราว์เซอร์จริงทดสอบ flow ครบเอง** (ค้นหา, filter, ดูรายละเอียด, เพิ่ม/แก้ไขเครื่องมือ, เพิ่ม/แก้ไขประวัติสอบเทียบ) ยืนยันว่าทำงานถูกต้องทุกหน้า — หมายเหตุ: Claude ไม่สามารถ screenshot/คลิกเบราว์เซอร์จริงบนเครื่องนี้ได้เอง (Browser pane เป็น sandbox แยก เข้าถึง localhost ของเครื่องนี้ไม่ได้ และ Claude in Chrome extension ยังไม่ได้เชื่อมต่อ) จึงให้ผู้ใช้ตรวจสอบด้วยตนเองก่อน commit
Commit: feat: main UI pages (ดู hash จริงจากคำสั่ง `git log`)
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้:
- มีหน้า Login หรือไม่ → รอถามที่จุดหยุดทดสอบ 70% (หลัง Module 4)
- Threshold วันแจ้งเตือนล่วงหน้า → รอถามก่อนเริ่ม Module 6
- Column mapping ของไฟล์ Excel/CSV ที่จะ import จริง → รอถามก่อนเริ่ม Module 4
- เวลาที่พร้อมผูก remote GitHub → รอถามก่อน Module 8
- แนะนำ: ติดตั้ง Claude in Chrome extension บนเครื่องนี้ (ถ้าต้องการให้ Claude ทดสอบ UI ผ่านเบราว์เซอร์จริงได้เองใน Module ถัดไป)

---

## [2026-07-14] สรุปสถานะโปรเจกต์ท้าย session (หยุดพักตามคำขอผู้ใช้)
สถานะ: Module 0–3 ผ่านครบแล้ว, พักงานตามคำขอผู้ใช้ ยังไม่เริ่ม Module 4
สิ่งที่ทำสะสมถึงตอนนี้:
- Module 0: Environment Setup & Repo Init — ผ่าน (XAMPP: Apache 2.4.58 / PHP 8.2.12 / MariaDB 10.4.32, Composer 2.10.2, โครงสร้างโฟลเดอร์, Skills 5 ตัว, git init)
- Module 1: Database Design — ผ่าน (5 ตาราง + migration/seed script, ทดสอบ idempotent แล้ว)
- Module 2: Backend Core CRUD API — ผ่าน (Equipment + CalibrationRecord CRUD ผ่าน REST API, validate ฝั่ง server ครบ)
- Module 3: Frontend หลัก — ผ่าน (หน้ารายการ/รายละเอียด/ฟอร์ม เพิ่ม-แก้ไข equipment และ calibration records ผู้ใช้ทดสอบเบราว์เซอร์จริงยืนยันแล้ว)
Git: local commits ทั้งหมด 5 ตัว ล่าสุดคือ `0c6798d` (feat: main UI pages) — ยังไม่ได้ผูก remote และยังไม่ push
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้ (สะสม ยังไม่ได้ตอบ):
- Column mapping ของไฟล์ Excel/CSV ที่จะ import จริง → ต้องถามก่อนเริ่ม Module 4 (ขั้นต่อไป)
- มีหน้า Login หรือไม่ → รอถามที่จุดหยุดทดสอบ 70% (หลัง Module 4)
- Threshold วันแจ้งเตือนล่วงหน้า (เช่น 30/15/7 วัน) → รอถามก่อนเริ่ม Module 6
- เวลาที่พร้อมผูก remote GitHub และยืนยัน auth → รอถามก่อน Module 8
Session ถัดไป: เริ่มจากถามผู้ใช้เรื่อง column mapping ก่อนเริ่ม Module 4 (Import Excel/CSV) ตามกติกาข้อ 5 ของ CLAUDE.md

## [2026-07-14] Module 4-8 — Import/Dashboard/Notifications/Login/Final Push
สถานะ: ผ่านทั้งหมด — โปรเจกต์ครบทุก Module ใน WBS แล้ว
สิ่งที่ทำ:
- **Module 4 (Import Excel/CSV)**: ยืนยัน column mapping จริงจากภาพใบรับรองสอบเทียบที่ผู้ใช้ส่งมา (TKC Progress) → สร้าง mockup ไฟล์ Excel (`database/seeds/calibration_import_mockup.xlsx`, ข้อมูลสมมติทั้งหมด) แทนไฟล์จริงที่เป็นความลับบริษัท → เขียน `ImportMappingService` validate ทีละแถว → เพิ่ม endpoint `/api/import/commit` ย้ายเฉพาะแถวถูกต้องเข้า `equipment`/`calibration_records` จริง (find-or-create ตาม control number กันข้อมูลซ้ำ)
- **Module 5 (Dashboard)**: เก็บ Chart.js v4.5.1 ไว้ในโปรเจกต์ (ไม่ใช้ CDN ตามที่ผู้ใช้เลือก), สร้าง `DashboardStats` รวมสรุปสถานะเครื่องมือ/การครบกำหนด/ผลสอบเทียบ, หน้า `dashboard.html` พร้อมกราฟ 3 ชุด
- **Module 6 (แจ้งเตือน)**: threshold 30/15/7 วัน (ยืนยันกับผู้ใช้แล้ว), ส่งครั้งเดียวต่อรอบสอบเทียบ (ผูกกับ calibration_record_id), ส่งไปยัง LINE group เดียวผ่าน LINE Messaging API (`LineMessagingService`), ทริกเกอร์ผ่าน `POST /api/notifications/run` + Windows Task Scheduler, เพิ่มรายการ "เครื่องมือที่ต้องติดตาม" ในหน้า Dashboard ด้วย
- **Module 7 (Login & Role)**: ผู้ใช้ยืนยันต้องการ login แบบง่าย + บังคับทันทีทุกหน้า/API, เพิ่ม `password_hash` เข้าตาราง `users`, สร้าง session-based auth (`AuthController`, `guardAuth()` ฝั่ง frontend), หน้า `login.html`
- **Module 8 (Final Push)**: เขียน `README.md`, รัน full-system smoke test ผ่าน curl ครบทุก endpoint (auth, CRUD, import, dashboard, notifications, logout) ผ่านหมด, ผูก remote `origin` เข้ากับ `https://github.com/whoseyoudaddy22-ui/calbration-status-and-tracking-system` และ push local `master` → remote `main` สำเร็จ (13 commits)
Commit: ดูรายการเต็มด้วย `git log` (ล่าสุดคือ `docs: add project README`)
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้: ไม่มี — WBS ครบทุก Module แล้ว งานคงเหลือคือ maintenance/feature เพิ่มเติมตามที่ผู้ใช้ร้องขอในอนาคต (เช่น ตั้งค่า LINE_CHANNEL_ACCESS_TOKEN/LINE_TARGET_ID จริง, ตั้ง Windows Task Scheduler จริง, เปลี่ยนรหัสผ่านทดสอบก่อนใช้งานจริง)

## [2026-07-14] Post-Module 8 — เพิ่ม redirect หน้าแรก
สถานะ: ผ่าน
สิ่งที่ทำ: เพิ่ม redirect จาก `/` ไปหน้า `/login.html` อัตโนมัติ (ก่อนหน้านี้เข้า root แล้วไม่มีอะไรแสดง) ทดสอบผ่าน curl และเบราว์เซอร์แล้ว
Commit: `fix: redirect root path to login page` (push แล้ว)
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้: ไม่มี — พักงานตามคำขอผู้ใช้ กลับมาทำต่อได้ตามปกติ สถานะโปรเจกต์ทั้งหมดอยู่ใน git + README.md + PROGRESS.md แล้ว
