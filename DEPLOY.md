# DEPLOY.md — คู่มือติดตั้ง/ส่งมอบระบบบนเครื่องลูกค้า (ผ่าน AnyDesk หรือ on-site)

> ใช้คู่กับ [README.md](README.md) (ขั้นตอน dev ทั่วไป) และ [CLAUDE.md](CLAUDE.md) (กติกาโปรเจกต์)
> ไฟล์นี้เจาะจงสำหรับ "วันส่งมอบจริง" บนเครื่องของลูกค้า ไม่ใช่เครื่อง dev

---

## 0. เตรียมตัวก่อนต่อ AnyDesk

- [ ] ยืนยันสิทธิ์เข้าถึง repo: `https://github.com/whoseyoudaddy22-ui/calbration-status-and-tracking-system`
- [ ] เตรียมค่าจริงไว้ต่างหาก (**ห้ามพิมพ์ในแชท/ส่งไฟล์ผ่านช่องทางไม่ปลอดภัย** ให้พิมพ์เองตอน remote อยู่บนเครื่องลูกค้า):
  - รหัสผ่าน MariaDB (หรือใช้ `root` ว่างถ้าเป็น XAMPP default เฉพาะ dev/demo เท่านั้น)
  - `LINE_CHANNEL_ACCESS_TOKEN` และ `LINE_TARGET_ID` ตัวจริงของลูกค้า (ถ้าลูกค้ายังไม่มี ใช้ค่าว่างไปก่อน แล้วเปิดใช้ทีหลังได้)
  - รายชื่อพนักงาน Technical Support จริง 11 คน (ชื่อ/username ที่ต้องการ) — ถ้ายังไม่มี ให้ข้ามการ import ตอนนี้ ใช้ account admin ตั้งต้นไปก่อน
- [ ] เช็กสเปกเครื่องลูกค้าให้ตรงกับ [CLAUDE.md](CLAUDE.md) หัวข้อ 2: PHP 8.2+, MariaDB/MySQL, Composer (แนะนำติดตั้งผ่าน XAMPP ตัวเดียวจบ)
- [ ] เตรียม Git ให้เครื่องลูกค้า (ติดตั้งจาก git-scm.com ถ้ายังไม่มี)

---

## 1. Clone โปรเจกต์บนเครื่องลูกค้า

```bash
git clone https://github.com/whoseyoudaddy22-ui/calbration-status-and-tracking-system.git
cd calbration-status-and-tracking-system
```

---

## 2. ติดตั้ง dependency

```bash
composer install
```

---

## 3. ตั้งค่า .env

```bash
cp .env.example .env
```

แก้ค่าใน `.env` ให้ตรงกับเครื่องลูกค้า (พิมพ์เองตอน remote อยู่ ไม่ paste จากที่อื่น):

```
DB_HOST=localhost
DB_NAME=calibration_system
DB_USER=root
DB_PASSWORD=

LINE_CHANNEL_ACCESS_TOKEN=
LINE_TARGET_ID=
```

> `.env` ไม่ถูก commit ลง git อยู่แล้ว (ดู `.gitignore`) — ปลอดภัยต่อ repo แต่ยังคงเป็นความลับ ต้องดูแลเองบนเครื่องลูกค้า

---

## 4. สร้างฐานข้อมูล + รัน migration

เปิด MariaDB ผ่าน XAMPP Control Panel ก่อน แล้ว:

```bash
php database/migrate.php
```

สคริปต์นี้จะสร้าง database และตารางทั้งหมด (`equipment`, `calibration_records`, `users`, `notification_log`, `import_staging`) พร้อม track เวอร์ชัน migration ไว้ในตาราง `schema_migrations`

---

## 5. ข้อมูลตั้งต้น — เลือกโหมดให้ตรงกับวัตถุประสงค์วันนี้

**โหมด Demo ให้ลูกค้าดู (ใช้ข้อมูลสมมติ):**
```bash
php database/seed.php
```
ได้ account ทดสอบตาม [README.md](README.md) (`admin1` / `Password123!` เป็นต้น) และเครื่องมือตัวอย่างไว้โชว์ flow

**โหมดส่งมอบใช้งานจริง (ยังไม่มีข้อมูลพนักงาน/เครื่องมือจริง):**
- **อย่ารัน** `database/seed.php` เพราะเป็นข้อมูลสมมติทั้งหมด
- สร้าง admin account แรกด้วยมือผ่านหน้า User Management (ต้องมี seed อย่างน้อย 1 account เพื่อ login เข้าไปสร้าง user อื่นต่อ — ถ้ายังไม่มีเลย ให้แจ้งทีม dev ให้รัน SQL insert admin คนแรกให้)
- Import รายชื่อพนักงานจริง 11 คนทีหลังผ่านหน้า User Management เมื่อได้ข้อมูลจากลูกค้า
- Import ข้อมูลเครื่องมือจริงผ่านหน้า Import Excel/CSV (Module 4) แทนการ seed

---

## 6. รันเว็บเซิร์ฟเวอร์

```bash
php -S localhost:8000 -t public public/index.php
```

เปิดเบราว์เซอร์ที่ `http://localhost:8000` — ระบบจะพาไปหน้า login อัตโนมัติ

> นี่คือ PHP built-in server เหมาะกับ demo/พิสูจน์ระบบหน้าลูกค้า ถ้าจะให้รันถาวรบนเครื่องลูกค้า (ไม่ปิดเมื่อปิด terminal) แนะนำตั้งเป็น Apache site ผ่าน XAMPP (`httpd-vhosts.conf`) แทน — เป็นการตั้งค่า system ที่ควรให้ผู้ใช้/ลูกค้าทำเองหรือยืนยันก่อน

---

## 7. เช็กก่อนโชว์ลูกค้า (Smoke test)

- [ ] Login ด้วย account จริงหรือ account ทดสอบได้
- [ ] หน้า Dashboard โหลดกราฟและสรุปสถานะถูกต้อง (`/api/dashboard/summary`)
- [ ] หน้ารายการ/รายละเอียดเครื่องมือค้นหาได้
- [ ] Logout ทำงานปกติ
- [ ] **ระวัง:** ปุ่มแจ้งเตือนใน Dashboard (`POST /api/notifications/run`) จะยิง LINE จริงถ้า `.env` มี token จริงอยู่ — อย่ากดโดยไม่ตั้งใจตอน demo

---

## 8. หลังส่งมอบ (งานที่ต้องทำ ไม่ใช่ Claude ทำแทน)

- [ ] **เปลี่ยนรหัสผ่านทดสอบทั้งหมด** ถ้าใช้ seed data ระหว่าง demo แล้วจะใช้งานจริงต่อ
- [ ] ตั้งค่า **Windows Task Scheduler** ให้เรียก `POST /api/notifications/run` อัตโนมัติตามรอบที่ต้องการ (เช่นทุกเช้า) — เป็นการตั้งค่าระดับ system ของเครื่องลูกค้า ให้ผู้ดูแลระบบฝั่งลูกค้าหรือผู้ใช้เป็นคนตั้งเอง
- [ ] ยืนยัน `LINE_CHANNEL_ACCESS_TOKEN` / `LINE_TARGET_ID` เป็นค่าจริงของลูกค้า (ไม่ใช่ token ทดสอบ)
- [ ] สำรอง (backup) ฐานข้อมูลเป็นระยะตามนโยบายของลูกค้า (ไม่อยู่ในสโคปงานพัฒนานี้)

---

## 9. Troubleshooting เร็วๆ

| อาการ | สาเหตุที่พบบ่อย |
|---|---|
| หน้าเว็บ error เชื่อมต่อ DB ไม่ได้ | ตรวจ `.env` (`DB_HOST`/`DB_USER`/`DB_PASSWORD`) และเช็กว่า MariaDB ใน XAMPP เปิดอยู่ |
| `composer install` ไม่ผ่าน | เช็กเวอร์ชัน PHP (`php -v` ต้อง 8.2+) และว่ามี `composer` อยู่ใน PATH |
| Import Excel ไม่ทำงาน | เช็กว่า `composer install` ดึง PhpSpreadsheet มาครบ และไฟล์ที่อัปโหลดตรงกับ column mapping ที่ตกลงกันไว้ |
| แจ้งเตือน LINE ไม่ส่ง | เช็ก `LINE_CHANNEL_ACCESS_TOKEN`/`LINE_TARGET_ID` ใน `.env` และดู `notification_log` ว่ามี error message อะไรบันทึกไว้ |
