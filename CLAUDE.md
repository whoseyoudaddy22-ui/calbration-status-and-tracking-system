# CLAUDE.md — Calibration Status Display & Tracking System

> ไฟล์นี้คือแหล่งความจริงหลัก (single source of truth) สำหรับ Claude Code ในการพัฒนาโปรเจกต์นี้
> อ่านไฟล์นี้ทุกครั้งก่อนเริ่ม session ใหม่

---

## 0. กติกาการทำงาน (อ่านก่อนทุกอย่าง)

1. **ห้ามลงมือทำหลาย Module รวดเดียว** — ทำทีละ Module ตามลำดับใน "แผนงาน (WBS)" ด้านล่างเท่านั้น
2. **ก่อนเริ่ม Module ใหม่ทุกครั้ง ต้องสรุปให้ผู้ใช้ทราบก่อนว่าจะทำอะไร แล้วรอการอนุญาตอย่างชัดเจน** ห้ามข้ามไปทำเองแม้ Module ก่อนหน้าจะผ่านแล้วก็ตาม
3. เมื่อ Module ใดทดสอบผ่านแล้ว ให้ `git commit` ทันที (local เท่านั้น) — **ห้าม push** จนกว่าผู้ใช้จะสั่งชัดเจนว่า "push ได้"
4. จบทุก session ให้สรุปสถานะงานต่อท้ายไฟล์ `PROGRESS.md` (ดูหัวข้อ 6)
5. **ห้ามใช้โครงสร้างคอลัมน์จากไฟล์ภาพตัวอย่าง Excel ที่ผู้ใช้เคยส่งให้ Claude (บนเว็บ) เป็นต้นแบบ Schema หรือฟอร์ม Import โดยพลการ** — ต้องถามผู้ใช้เพื่อขอ column mapping ที่ต้องการจริงก่อนเริ่ม Module Import (Module 4)
6. เมื่อพบทางเลือกทางเทคนิคที่กระทบโครงสร้างระบบ (เช่น library, เวอร์ชัน, สถาปัตยกรรม) ให้เสนอทางเลือกสั้นๆ พร้อมเหตุผล แล้วถามผู้ใช้ ไม่ตัดสินใจเองเงียบๆ
7. ห้าม commit ข้อมูลลับ (LINE Channel Access Token, DB password) ลง git — ใช้ไฟล์ `.env` และใส่ใน `.gitignore` เสมอ

---

## 1. ภาพรวมโปรเจกต์

- **ชื่อโปรเจกต์ (ไทย):** ระบบแสดงผลและติดตามสถานะการสอบเทียบเครื่องมือ กรณีศึกษา บริษัท ทีเคซี โปรเกรส จำกัด
- **ชื่อโปรเจกต์ (Eng):** Calibration Status Display and Tracking System — Case Study: TKC Progress Co., Ltd.
- **ปัญหาที่แก้:** ข้อมูลการสอบเทียบเครื่องมือเดิมเก็บใน Excel กระจัดกระจาย ค้นหา/ติดตามวันครบกำหนดยาก เสี่ยงหลงลืมหรือดำเนินการล่าช้า
- **กลุ่มผู้ใช้:** พนักงานแผนก Technical Support จำนวน 11 คน (สิทธิ์เท่ากันทุกคนในเวอร์ชันแรก)
- **เป้าหมายระบบ:**
  - ค้นหา/ตรวจสอบสถานะเครื่องมือได้รวดเร็ว
  - แสดงผลผ่าน Dashboard และกราฟสรุป
  - แจ้งเตือนเครื่องมือที่ใกล้ครบกำหนด/หมดอายุการสอบเทียบ

---

## 2. Tech Stack

| ส่วน | เทคโนโลยี | สถานะ |
|---|---|---|
| Frontend | HTML5, CSS3, JavaScript (Vanilla) + Chart.js | ยืนยันแล้ว |
| Backend | PHP 8.2.12 (OOP + PDO, ไม่ใช้ framework ใหญ่) | ยืนยันแล้ว |
| Database | MariaDB 10.4.32 (ผ่าน XAMPP) | ยืนยันแล้ว |
| Import Excel/CSV | PhpSpreadsheet (ผ่าน Composer 2.10.2) | ยืนยันแล้ว |
| แจ้งเตือน | Dashboard in-app + LINE Messaging API | ยืนยันแล้ว — **ไม่ใช้ LINE Notify เพราะถูกยกเลิกบริการไปแล้วตั้งแต่ 31 มี.ค. 2025** |
| Dev Environment | XAMPP (ติดตั้งที่ `C:\xampp`) — Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32 | ยืนยันแล้ว (ตรวจสอบเครื่องจริงผ่าน Module 0) |

**หมายเหตุ Module 0 (อัปเดต 2026-07-13):** ตรวจเครื่องจริงเสร็จแล้ว — ติดตั้ง XAMPP (Apache 2.4.58 + PHP 8.2.12 + MariaDB 10.4.32) และ Composer 2.10.2 เรียบร้อย เพิ่ม `C:\xampp\php` เข้า System PATH แล้ว ตารางด้านบนอัปเดตให้ตรงกับของจริงแล้ว

---

## 3. โครงสร้างโฟลเดอร์ (มาตรฐาน)

```
Calibration_system/
├── CLAUDE.md              (ไฟล์นี้)
├── PROGRESS.md            (log ความคืบหน้าแต่ละ session)
├── .gitignore
├── .env.example
├── public/                (entry point, index.php, assets ที่ public เข้าถึงได้)
├── src/
│   ├── controllers/
│   ├── models/
│   ├── services/          (เช่น LineMessagingService, ExcelImportService)
│   └── views/
├── database/
│   ├── migrations/
│   └── seeds/
├── config/
└── .claude/
    └── skills/            (Skills เฉพาะโปรเจกต์นี้ — ดูหัวข้อ 7)
```

---

## 4. Database — แนวทางออกแบบ (รายละเอียดเต็มทำใน Module 1)

ตารางหลักที่ต้องมี (ออกแบบจากความรู้มาตรฐานของข้อมูลใบสอบเทียบเครื่องมือ **ไม่ใช่จากไฟล์ภาพตัวอย่างที่ผู้ใช้ส่งมาก่อนหน้านี้**):

- `equipment` — ข้อมูลหลักเครื่องมือ (รหัส, ชื่อ, รุ่น, ผู้ผลิต, serial number, control number)
- `calibration_records` — ประวัติการสอบเทียบต่อเครื่องมือ 1 รายการ (วันที่สอบเทียบ, วันครบกำหนด, หน่วยงานสอบเทียบ, เลขที่ใบรับรอง, ผลลัพธ์)
- `users` — มี field `role` เป็น enum/lookup รองรับ `admin`, `technical_support`, `auditor`, `visitor` (ตอนนี้ทุกคน role เดียวกัน แต่ schema ต้องขยายได้ในอนาคตโดยไม่ต้อง migrate ใหญ่)
- `notification_log` — บันทึกการแจ้งเตือนที่ส่งไปแล้ว (กันแจ้งซ้ำ)
- `import_staging` — ตารางพักข้อมูลตอนนำเข้าจาก Excel/CSV ก่อนยืนยันบันทึกจริง

---

## 5. แผนงาน (WBS) — ทำทีละ Module เท่านั้น

| # | Module | เป้าหมาย | Commit เมื่อผ่าน |
|---|---|---|---|
| 0 | Environment Setup & Repo Init | ตรวจเครื่องจริง, `git init` (local), โครงสร้างโฟลเดอร์, `.gitignore`, สร้าง `.claude/skills/` | `chore: initial project scaffold` |
| 1 | Database Design | Schema ตามหัวข้อ 4, migration script, seed ข้อมูลทดสอบ | `feat: database schema and migrations` |
| 2 | Backend Core (CRUD API) | CRUD equipment + calibration_records, validation ฝั่ง server | `feat: core CRUD API` |
| 3 | Frontend หลัก | หน้ารายการ/ค้นหา, หน้ารายละเอียด, ฟอร์มเพิ่ม/แก้ไข | `feat: main UI pages` |
| 4 | Import Excel/CSV | **ต้องถามผู้ใช้เรื่อง column mapping ก่อนเริ่ม** — ใช้ PhpSpreadsheet, preview ก่อนยืนยัน | `feat: excel/csv import feature` |
| — | 🔴 **จุดหยุดทดสอบใหญ่ (~70%)** | ทดสอบทั้งระบบรอบแรก + **ถามผู้ใช้ตัดสินใจเรื่องหน้า Login** ตรงนี้ | — |
| 5 | Dashboard & กราฟสรุป | สรุปจำนวน/สถานะเครื่องมือด้วย Chart.js | `feat: dashboard with summary charts` |
| 6 | ระบบแจ้งเตือน | ตรวจวันครบกำหนด (**ถามผู้ใช้เรื่อง threshold วันแจ้งเตือน เช่น 30/15/7 วัน ก่อนเริ่ม**), แจ้งเตือนใน Dashboard + LINE Messaging API | `feat: due-date alert system` |
| 7 | User & Role Scaffold | Login พื้นฐาน (ถ้าตัดสินใจว่าเอา), ตาราง role พร้อมใช้จริง | `feat: user roles scaffold` |
| 8 | Polish, Docs, Final Push | README, ทดสอบรอบสุดท้าย, **ผูก remote + push จริงเฉพาะตอนนี้** | `chore: final polish and docs` |

---

## 6. PROGRESS.md — รูปแบบบันทึกท้าย session

ทุกจบ session ให้ append ข้อความรูปแบบนี้ต่อท้ายไฟล์ `PROGRESS.md`:

```
## [วันที่] Module X — [ชื่อ Module]
สถานะ: ผ่าน / ยังไม่เสร็จ / ติดปัญหา
สิ่งที่ทำ: ...
Commit: <commit hash หรือข้อความ commit>
สิ่งที่ต้องตัดสินใจ/รอผู้ใช้: ...
```

---

## 7. Skills เฉพาะโปรเจกต์ (`.claude/skills/`)

สร้างใน **Module 0** โดย Claude Code เอง (ไม่ใช่ skill ส่วนตัวบน claude.ai):

1. `db-schema-convention` — กติกาตั้งชื่อตาราง/คอลัมน์, มาตรฐาน migration
2. `excel-import-rules` — ขั้นตอน validate ก่อน import, การจัดการ error row, ต้องถาม column mapping ก่อนเสมอ
3. `line-messaging-integration` — วิธีเรียก LINE Messaging API (Push Message), การเก็บ token ผ่าน `.env` เท่านั้น
4. `dashboard-chart-style` — มาตรฐานสี/รูปแบบกราฟให้ทุกหน้าดูเป็นชุดเดียวกัน
5. `git-commit-convention` — รูปแบบข้อความ commit (feat/fix/chore) และเงื่อนไขก่อน push

---

## 8. รายการที่ยังไม่ตัดสินใจ (ต้องถามผู้ใช้ ณ จุดที่ระบุ)

- [ ] มีหน้า Login หรือไม่ → ตัดสินใจที่จุดหยุดทดสอบ 70% (หลัง Module 4)
- [ ] Threshold วันแจ้งเตือนล่วงหน้า (เช่น 30/15/7 วัน) → ถามก่อนเริ่ม Module 6
- [ ] Column mapping ของไฟล์ Excel/CSV ที่จะ import จริง → ถามก่อนเริ่ม Module 4
- [ ] เวลาที่พร้อมผูก remote GitHub และยืนยัน auth (`gh auth login` หรือ token) → ถามก่อน Module 8

---

## 9. Git & Remote

- Repo local เท่านั้นตั้งแต่ Module 0–7
- Remote: `https://github.com/whoseyoudaddy22-ui/calbration-status-and-tracking-system` — **ผูกและ push เฉพาะ Module 8** หลังยืนยัน auth พร้อมใช้งาน
