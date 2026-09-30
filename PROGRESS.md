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

---

## [2026-07-18] Post-Module 8 — UI redesign (sidebar, Blueprint theme, responsive)
สถานะ: ผ่าน
สิ่งที่ทำ:
- เปิด environment ทดสอบจริง: MariaDB (XAMPP) + PHP built-in server (`php -S localhost:8000 -t public public/index.php`), ทดสอบ login ครบทั้ง 3 seed user (`admin1`/`support1`/`support2`, รหัสผ่านทดสอบ `Password123!`) ผ่าน role admin และ technical_support
- **รอบที่ 1 — Sidebar redesign**: เปลี่ยนจาก topbar แนวนอนเป็น sidebar ซ้ายคงที่ (โลโก้/เมนู/user info), page-header พร้อมปุ่ม primary action มุมขวาบน, ปุ่มแก้ไข/ลบในตารางเป็น icon-only, zebra stripe ตาราง — อ้างอิงแนวคิดจาก skill `ui-design-system` (ของโปรเจกต์อื่น) แต่ไม่เพิ่ม React/Tailwind/shadcn ตามที่ยืนยันกับผู้ใช้ (ยังเป็น vanilla CSS/JS) — ผู้ใช้รู้สึกว่าดีไซน์นี้ยังดูเหมือนอีกโปรเจกต์เกินไป
- ออกแบบ 3 ทางเลือกธีมใหม่ (Blueprint / Workshop / Signal) เป็น mockup ใน Artifact ให้ผู้ใช้เลือก — ผู้ใช้เลือกแบบ **A: Blueprint** (โทนกระดาษเขียนแบบวิศวกรรม, สีน้ำเงินเหล็กเดียว, ตัวเลข/รหัส monospace, ขีดมุมการ์ดแบบ crop-mark)
- **รอบที่ 2 — Blueprint theme**: ปรับ color tokens ทั้งหมดใน `style.css` (พื้นหลังฟ้าเทาอ่อน, sidebar พื้นขาว, accent น้ำเงินเหล็ก `#2b6f8e`), เพิ่มลายกริดจางๆ หลังเนื้อหา, crop-mark บนการ์ด/stat-card, เปลี่ยนตัวเลข/รหัส/วันที่ในตารางเป็น monospace, ปรับสีกราฟ Chart.js (`chart-theme.js`) ให้หม่นลงตามธีม, ปรับหน้า login ให้เข้าธีมเดียวกัน
- **รอบที่ 3 — Responsive**: เพิ่มระบบ responsive 3 ระดับใน `style.css` + ไฟล์ใหม่ `assets/js/nav-toggle.js`:
  - Desktop (>1024px): sidebar เต็ม 240px
  - Tablet/iPad (641–1024px): sidebar ยุบเหลือ icon-only rail 72px, stat-grid 2 คอลัมน์, chart-grid 1 คอลัมน์
  - สมาร์ทโฟน (≤640px): sidebar เป็น off-canvas drawer เปิด/ปิดด้วยปุ่มแฮมเบอร์เกอร์ + overlay, stat/chart/form-grid เหลือ 1 คอลัมน์, ห่อทุกตารางด้วย `.table-scroll` ให้เลื่อนแนวนอนได้แทนที่จะพังเลย์เอาต์
  - ทดสอบผ่าน computed styles ที่ 1280px/820px/390px ครบทุก breakpoint (รวมกลไกเปิด/ปิด drawer) — เจอ artifact ปลอมจาก CSS transition ค้างใน headless browser ระหว่างทดสอบ (ไม่ใช่บั๊กจริง ยืนยันด้วย `getAnimations().finish()`)
ไฟล์ที่แก้ไข: `assets/css/style.css`, `assets/js/chart-theme.js`, `assets/js/nav-toggle.js` (ใหม่), `dashboard.html`, `equipment-list.html`, `equipment-detail.html`, `equipment-form.html`, `import.html`, `login.html`
Commit:
- `45cc90f` feat: redesign UI with sidebar navigation and refreshed component styles (รอบที่ 1)
- `43c70bf` feat: apply Blueprint theme and add responsive layout for tablet/mobile (รอบที่ 2+3)
ทั้งสอง commit เป็น local เท่านั้น ยังไม่ push
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้: ไม่มีเพิ่มเติมจาก session นี้ — งานคงค้างเดิมยังอยู่ (ตั้งค่า LINE token จริง, Windows Task Scheduler, เปลี่ยนรหัสผ่านทดสอบก่อนใช้งานจริง)
ปิด session: หยุด PHP built-in server และ MariaDB (XAMPP) ตามคำขอผู้ใช้ กลับมาทำต่อได้วันถัดไป

---

## [2026-07-19] ตรวจสอบสโคปตามไฟล์นำเสนอ + ตั้งค่า LINE token จริง
สถานะ: ผ่าน
สิ่งที่ทำ:
- เปิด environment ทดสอบต่อ (MariaDB + PHP built-in server) ตรวจสอบ UI ที่ทำไว้เมื่อวาน (Blueprint theme + responsive) ยังทำงานถูกต้องครบทุก breakpoint
- ผู้ใช้ส่งไฟล์นำเสนอโครงงาน (`ระบบแสดงผลและติดตามสถานะการสอบเทียบเครื่องมือ....pdf`, 5 หน้า) ให้ตรวจสอบสโคป — ไฟล์มีปัญหา text layer เสีย (font ไม่มี ToUnicode CMap) จึงแปลงเป็นภาพด้วย PyMuPDF แล้วอ่านด้วยสายตาแทน — สรุปผล: สโคปที่ทำไปทั้งหมด (ประชากร 11 คน Technical Support, เทคโนโลยี HTML5/CSS/JS/PHP/MySQL, Dashboard+กราฟ, แจ้งเตือนใกล้ครบกำหนด, ที่มาจาก Excel) ตรงกับไฟล์นำเสนอ ไม่มีจุดที่ทำเกินขอบเขต
- **ตั้งค่า LINE Messaging API จริง**: ผู้ใช้สร้าง Provider + Messaging API Channel ใน LINE Developers Console/OA Manager เอง ได้ค่า Channel access token (long-lived) และ user ID (`Ue3d2b1f...`) มาให้ → ใส่ลง `.env` จริง (`LINE_CHANNEL_ACCESS_TOKEN`, `LINE_TARGET_ID`) — **ไม่ commit** (`.env` อยู่ใน `.gitignore` แล้ว)
- Restart PHP dev server เพื่อให้อ่านค่า `.env` ใหม่ (built-in server เป็น process เดียวรันต่อเนื่อง ค่าที่ตั้งด้วย `putenv` ในคำขอแรกจะค้างอยู่จนกว่าจะ restart)
- ทดสอบส่งจริงผ่านปุ่ม "ตรวจสอบและส่งแจ้งเตือนตอนนี้" ในหน้า Dashboard → ส่งสำเร็จ 2 รายการ (EQ-0002 Pressure Gauge threshold 7 วัน, EQ-0003 Torque Wrench threshold 30 วัน) บันทึกลง `notification_log` ถูกต้อง — **ผู้ใช้ยืนยันได้รับข้อความจริงในแอป LINE แล้ว** (แนบภาพหน้าจอ LINE ยืนยัน)
Commit: (ดู hash จริงจาก `git log` — เฉพาะ `PROGRESS.md`, ไม่มีการแก้โค้ดโปรเจกต์รอบนี้)
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้: งานคงค้างที่เหลือ — ตั้ง Windows Task Scheduler จริงสำหรับรันแจ้งเตือนอัตโนมัติ, เปลี่ยนรหัสผ่านทดสอบ (`Password123!`) ก่อนใช้งานจริง, import รายชื่อพนักงาน Technical Support จริง 11 คน (ตอนนี้มีแค่ user ทดสอบ 3 คน)

---

## [2026-07-19] เพิ่มระบบจัดการผู้ใช้ (admin-only CRUD) — บันทึกย้อนหลัง
> หมายเหตุ: entry นี้เขียนย้อนหลังหลัง context window ถูกล้างกลาง session ทำให้ไม่ได้ append ตอนจบ session จริง สรุปจาก `git show d67ddfd` และ CLAUDE.md ข้อ 4 กำหนดให้ทุก session ต้องมี log

สถานะ: ผ่าน
สิ่งที่ทำ: ปิดช่องว่างที่ใหญ่ที่สุดจากการตรวจสโคป (session ก่อนหน้า) — การ onboard พนักงาน Technical Support จริง 11 คนต้องมีทางสร้าง/แก้ไข/ปิดการใช้งาน account โดยไม่ต้องแก้ SQL มือ:
- เพิ่ม `src/controllers/UserController.php` (index/show/store/update/destroy) เฉพาะ admin เท่านั้นที่เรียกได้, validate username/full_name/role (enum admin/technical_support/auditor/visitor)/password (ขั้นต่ำ 8 ตัวอักษร), กันสร้าง username ซ้ำ, ตัด `password_hash` ออกจาก response เสมอ
- เพิ่ม method ใน `src/models/User.php` รองรับ CRUD ผ่าน PDO prepared statement, `deactivate()` เป็น soft action (ไม่ hard delete)
- `destroy()` กันแอดมิน deactivate บัญชีตัวเอง (เช็คกับ `$_SESSION['user_id']`)
- เพิ่ม route `/api/users` ใน `public/index.php` (GET list/detail, POST, PUT, DELETE)
- เพิ่มหน้า `users.html` + `user-form.html` (ฟอร์มเดียวใช้ทั้งเพิ่ม/แก้ไข) พร้อม JS (`users.js`, `user-form.js`)
- ซ่อนเมนู "จัดการผู้ใช้" ใน sidebar ทุกหน้าสำหรับ session ที่ role ไม่ใช่ admin
Commit: `d67ddfd` feat: add user management (admin-only CRUD) — local เท่านั้น
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้: ไม่มีเพิ่มเติม — งานคงค้างเดิมยังอยู่ (Windows Task Scheduler, เปลี่ยนรหัสผ่านทดสอบ, import รายชื่อจริง 11 คน — ตอนนี้ทำได้แล้วผ่านหน้านี้แต่ยังไม่ได้ import จริง)

---

## [2026-07-19] แนบไฟล์ใบรับรองสอบเทียบเข้า calibration record — บันทึกย้อนหลัง
> หมายเหตุ: entry นี้เขียนย้อนหลังด้วยเหตุผลเดียวกับ entry ก่อนหน้า สรุปจาก `git show c4f1718`

สถานะ: ผ่าน
สิ่งที่ทำ: ปิดช่องว่างที่สองจากการตรวจสโคป — ประวัติการสอบเทียบยังไม่มีทางอ้างอิงไฟล์ใบรับรองจริง:
- เพิ่ม `src/services/CertificateStorageService.php` — เก็บไฟล์ที่ `storage/certificates/` (นอก public web root ตั้งใจ ไม่ให้เข้าถึงตรงได้), จำกัดนามสกุล PDF/JPG/JPEG/PNG, ขนาดไม่เกิน 10MB, ตั้งชื่อไฟล์ใหม่แบบสุ่ม (`random_bytes` + นามสกุลเดิม) กันชนกันและกัน path/name เดา
- เพิ่ม migration `..._add_certificate_file_to_calibration_records_table.sql` และ column ใน `src/models/CalibrationRecord.php`
- เพิ่ม endpoint `/api/calibration-records/{id}/certificate` ใน `public/index.php`: GET = stream ไฟล์ (ผ่าน auth session เท่านั้น), POST = upload, DELETE = ลบไฟล์ — ผูกกับ `CalibrationRecordController` (เพิ่ม `uploadCertificate`/`streamCertificate`/`deleteCertificate`)
- เพิ่ม UI แนบไฟล์ (ไอคอนคลิปหนีบกระดาษ) ในหน้า `equipment-detail.html`/`equipment-detail.js`
- เพิ่ม `storage/certificates/.gitkeep` และปรับ `.gitignore` ไม่ commit ไฟล์ใบรับรองจริงที่อัปโหลด
Commit: `c4f1718` feat: attach certificate files to calibration records — local เท่านั้น
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้: ไม่มีเพิ่มเติม — งานคงค้างเดิมยังอยู่ (Windows Task Scheduler, เปลี่ยนรหัสผ่านทดสอบ, import รายชื่อจริง 11 คน)

---

## [2026-07-19] ตรวจสโคปรอบสอง + ยืนยันความพร้อม Demo + ปิด session
สถานะ: ผ่าน
สิ่งที่ทำ:
- อ่านไฟล์นำเสนอโครงงาน (`ระบบแสดงผลและติดตามสถานะการสอบเทียบเครื...pdf`, 5 หน้า — ไฟล์เดียวกับที่ตรวจไปแล้วก่อนหน้านี้ เนื้อหาไม่เปลี่ยน) ตรวจสโคปอีกรอบ: ประชากร (Technical Support 11 คน), เทคโนโลยี (HTML5/CSS/JS/PHP/MySQL, Dashboard+กราฟ, แจ้งเตือน) ตรงกับสิ่งที่ทำไปแล้วทั้งหมด — วัตถุประสงค์ข้อ 02 (หาประสิทธิภาพระบบ) และข้อ 04 (หาความพึงพอใจผู้ใช้) เป็นงานประเมิน/แบบสอบถามที่ต้องใช้คนจริงและอยู่นอกความรับผิดชอบงานพัฒนา — **ผู้ใช้ยืนยันชัดเจนว่าส่วนนี้เป็นความรับผิดชอบของผู้ว่าจ้าง ไม่ใช่ของ Claude/งานพัฒนา** จึงตัดออกจากรายการงานที่ต้องทำ
- เติม backfill entry ของ session ที่ context ถูกล้างกลางทาง (`d67ddfd`, `c4f1718`) ลง PROGRESS.md แล้ว commit (`adc8b94`)
- ตอบคำถามยืนยันเรื่อง Windows Task Scheduler: เป็นการตั้งค่าระดับ system ซึ่งอยู่ในหมวดที่ต้องให้ผู้ใช้ทำเองเสมอ (ไม่ใช่ Claude ดำเนินการแทน) และชี้ให้เห็นความเสี่ยงว่าถ้าตั้งจริงตอนนี้จะยิง LINE แจ้งเตือนจริงเพราะ `.env` มี token จริงอยู่แล้ว — ยังไม่ได้ตั้งค่า รอ deploy จริง
- **ตรวจสอบความพร้อม Demo**: เปิด MariaDB (XAMPP) + PHP built-in server (`localhost:8000`) ทดสอบ smoke test จริงผ่าน curl ครบ flow — login (`admin1`/`Password123!`) สำเร็จ, `/api/dashboard/summary` คำนวณสถิติ/due-date ถูกต้อง, `/api/equipment` และ `/api/users` (admin-only) ดึงข้อมูลได้ปกติ, static assets (CSS/JS) เสิร์ฟถูกต้อง, logout ทำงานปกติ, `git status` สะอาดไม่มีงานค้าง — **สรุปว่าพร้อม demo ให้ผู้ว่าจ้างดูได้** พร้อมแจ้งข้อควรระวัง 3 ข้อ: (1) ข้อมูลเป็น seed data ทดสอบยังไม่ใช่ของจริง (2) ปุ่มแจ้งเตือนใน Dashboard จะส่ง LINE จริงถ้ากด (3) รหัสผ่านทดสอบยังเป็นค่า default ควรระวังตอนโชว์
- ปิด session ตามคำขอผู้ใช้: หยุด PHP built-in server (`Stop-Process`) และ shutdown MariaDB แบบ graceful ผ่าน `mysqladmin -u root shutdown` (ไม่ใช่ Windows Service จึงปิดตรงได้ปลอดภัย ไม่กระทบ process อื่น) ยืนยันไม่มี process ค้างหลังปิด
Commit: (ดู hash จริงจาก `git log` — เฉพาะ `PROGRESS.md` ไม่มีการแก้โค้ดโปรเจกต์รอบนี้)
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้: งานคงค้างเดิมยังอยู่ทั้งหมด — ตั้ง Windows Task Scheduler จริง (ผู้ใช้ต้องทำเอง), เปลี่ยนรหัสผ่านทดสอบก่อนใช้งานจริง/ก่อน handover, import รายชื่อพนักงานจริง 11 คน (รอข้อมูลจากผู้ใช้/ลูกค้า) — แบบประเมินประสิทธิภาพและแบบสอบถามความพึงพอใจไม่อยู่ในสโคปงานพัฒนาอีกต่อไปตามที่ผู้ใช้ยืนยัน

---

## [2026-07-19] Push ขึ้น remote + ตรวจสอบสถานะล่าสุดก่อนล้าง context

สถานะ ณ จุดนี้: **ผ่าน — โค้ดครบ WBS Module 0–8 ทั้งหมด อยู่ใน git ครบ และ push ขึ้น GitHub แล้ว**

### สถานะ Git
- Push `master` → `origin/main` สำเร็จ (`752027c..fe39605`), ตอนนี้ local `master` sync ตรงกับ `origin/main` เป๊ะ (`up to date`, ไม่มี ahead/behind)
- `git status` สะอาด ไม่มีไฟล์ค้าง
- Commit ล่าสุด: `fe39605` chore: log scope re-check, demo readiness verification, and session close

### สถานะเครื่อง Dev
- PHP built-in server และ MariaDB (XAMPP) **ปิดแล้วทั้งคู่** (ตรวจสอบด้วย `Get-Process` ไม่พบ `mysqld`/`php` ค้าง) — วันถัดไปต้องเปิดใหม่เองก่อนเริ่มงาน:
  ```bash
  # เปิด MariaDB ผ่าน XAMPP Control Panel ก่อน แล้วค่อยรัน
  php -S localhost:8000 -t public public/index.php
  ```
- `.env` ยังมี LINE token จริงต่ออยู่ — ระวังเรื่องแจ้งเตือนจริงหลุดถ้ากดปุ่มทดสอบใน Dashboard

### รายการที่ต้องทำต่อวันพรุ่งนี้ (เรียงตามลำดับความสำคัญ)
1. **เปลี่ยนรหัสผ่านทดสอบ** `Password123!` ของทุก account ก่อนใช้งานจริง/ก่อน handover ให้ลูกค้า
2. **Import รายชื่อพนักงานจริง 11 คน** ผ่านหน้า User Management — รอข้อมูลจริง (ชื่อ/username/role) จากผู้ใช้ก่อนเริ่ม
3. **ตั้งค่า Windows Task Scheduler จริง** สำหรับรันแจ้งเตือน LINE อัตโนมัติ — เป็นการแก้ไข system settings ต้องให้ผู้ใช้ทำเอง Claude เตรียมคำสั่ง/ขั้นตอนให้ได้ถ้าต้องการ แต่ยังไม่ได้เตรียมไว้ ณ จุดนี้
4. งานส่วนแบบประเมินประสิทธิภาพ/แบบสอบถามความพึงพอใจ **ไม่อยู่ในสโคปงานพัฒนา** (ผู้ใช้ยืนยันแล้วว่าเป็นความรับผิดชอบของผู้ว่าจ้าง) — ไม่ต้องทำ ไม่ต้องติดตาม

หมายเหตุ: ผู้ใช้แจ้งว่าจะ clear context window ของ Claude Code 1 รอบหลังจากนี้ (ใกล้เต็ม) — เมื่อกลับมาทำงานวันถัดไป ให้เริ่มจากอ่าน PROGRESS.md entry นี้และ CLAUDE.md ก่อนเสมอ ไม่ต้องเดาสถานะจากความจำเก่า
