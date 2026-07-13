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
