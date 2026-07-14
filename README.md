# Calibration Status Display and Tracking System

ระบบแสดงผลและติดตามสถานะการสอบเทียบเครื่องมือ — กรณีศึกษา บริษัท ทีเคซี โปรเกรส จำกัด (TKC Progress Co., Ltd.)

ระบบสำหรับพนักงานแผนก Technical Support ใช้ค้นหา/ติดตามสถานะการสอบเทียบเครื่องมือ, นำเข้าข้อมูลจาก Excel/CSV, ดู Dashboard สรุป และรับแจ้งเตือนก่อนเครื่องมือครบกำหนดสอบเทียบผ่าน LINE

## Tech Stack

| ส่วน | เทคโนโลยี |
|---|---|
| Frontend | HTML5, CSS3, JavaScript (Vanilla) + Chart.js (vendored, ไม่ใช้ CDN) |
| Backend | PHP 8.2 (OOP + PDO, ไม่ใช้ framework ใหญ่) |
| Database | MariaDB 10.4 |
| Import Excel/CSV | PhpSpreadsheet (ผ่าน Composer) |
| แจ้งเตือน | Dashboard in-app + LINE Messaging API (Push Message) |
| Auth | PHP session, บังคับ login ทุกหน้า/API |

## ติดตั้งและรันครั้งแรก

ต้องมี PHP 8.2+, MariaDB/MySQL, Composer (แนะนำผ่าน XAMPP)

```bash
composer install
cp .env.example .env
# แก้ .env ให้ตรงกับ DB ของเครื่อง (DB_HOST, DB_NAME, DB_USER, DB_PASSWORD)
# และใส่ LINE_CHANNEL_ACCESS_TOKEN, LINE_TARGET_ID ถ้าต้องการเปิดใช้แจ้งเตือน LINE จริง

php database/migrate.php
php database/seed.php
php -S localhost:8000 -t public public/index.php
```

เปิดเบราว์เซอร์ที่ `http://localhost:8000` — ระบบจะพาไปหน้า login อัตโนมัติ

### Test credentials (ข้อมูลทดสอบเท่านั้น เปลี่ยนก่อนใช้งานจริง)

| Username | Password | Role |
|---|---|---|
| admin1 | Password123! | admin |
| support1 | Password123! | technical_support |
| support2 | Password123! | technical_support |

## โครงสร้างโฟลเดอร์

```
public/            entry point (index.php = router + REST API), หน้า HTML, assets
src/controllers/   รับ request, validate, เรียก model, ตอบ JSON
src/models/         query ต่อตาราง (PDO prepared statements)
src/services/       logic ที่ไม่ผูกกับตารางเดียว (import, LINE, notification)
database/migrations/  schema แบบ SQL ไฟล์ (รันผ่าน migrate.php, track ใน schema_migrations)
database/seeds/     ข้อมูลทดสอบ
.claude/skills/     กติกาเฉพาะโปรเจกต์สำหรับ Claude Code
```

## Features ตาม Module ที่พัฒนา

1. **Database** — `equipment`, `calibration_records`, `users`, `notification_log`, `import_staging`
2. **CRUD API** — `/api/equipment`, `/api/calibration-records`
3. **หน้าเว็บหลัก** — รายการ/ค้นหา/รายละเอียด/ฟอร์มเพิ่ม-แก้ไขเครื่องมือและประวัติสอบเทียบ
4. **นำเข้า Excel/CSV** — อัปโหลด → พักข้อมูลดิบใน `import_staging` → ตรวจสอบทีละแถว (แสดงเหตุผล error) → ยืนยันนำเข้าเฉพาะแถวที่ถูกต้อง
5. **Dashboard** — กราฟสรุปสถานะเครื่องมือ/การครบกำหนด/ผลสอบเทียบ (Chart.js)
6. **แจ้งเตือนครบกำหนด** — threshold 30/15/7 วัน, แจ้งครั้งเดียวต่อรอบสอบเทียบ, ส่งผ่าน LINE Messaging API + แสดงในหน้า Dashboard (ทริกเกอร์ผ่าน `POST /api/notifications/run`, ตั้งเวลาได้ด้วย Windows Task Scheduler)
7. **Login & Role** — session-based auth, บังคับ login ทุกหน้า/API, ตาราง `users` รองรับ role หลายระดับ (ตอนนี้ทุกคนมีสิทธิ์เท่ากัน)

## API Endpoints

ทุก endpoint (ยกเว้น `/api/auth/*`) ต้อง login ก่อน (session cookie)

- `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me`
- `GET/POST/PUT/DELETE /api/equipment[/:id]`
- `GET/POST/PUT/DELETE /api/calibration-records[/:id]`
- `POST /api/import/upload`, `GET /api/import/staging`, `DELETE /api/import/staging`, `POST /api/import/commit`
- `GET /api/dashboard/summary`
- `POST /api/notifications/run`, `GET /api/notifications/log`

## หมายเหตุ

- ตั้งค่าแจ้งเตือน LINE จริงต้องใส่ `LINE_CHANNEL_ACCESS_TOKEN` และ `LINE_TARGET_ID` ใน `.env` (ไม่ commit ค่าจริงลง git)
- `database/seeds/calibration_import_mockup.xlsx` เป็นไฟล์ตัวอย่างสำหรับทดสอบฟีเจอร์นำเข้า Excel เท่านั้น (ข้อมูลสมมติทั้งหมด)
