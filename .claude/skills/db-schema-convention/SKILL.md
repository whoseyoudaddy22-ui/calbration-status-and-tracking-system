---
name: db-schema-convention
description: Naming rules for tables/columns and migration script standards for this project's MySQL/MariaDB database. Use when designing schema, writing migrations, or reviewing SQL.
---

# DB Schema Convention

## การตั้งชื่อ
- ชื่อตาราง: `snake_case`, พหูพจน์ เช่น `equipment` (มาตรฐานเฉพาะทางถือเป็นเอกพจน์ได้), `calibration_records`, `users`, `notification_log`, `import_staging`
- ชื่อคอลัมน์: `snake_case` เช่น `created_at`, `due_date`, `certificate_no`
- Primary key: `id` (INT UNSIGNED AUTO_INCREMENT หรือ BIGINT UNSIGNED ถ้าคาดว่าข้อมูลจะโตมาก)
- Foreign key: `<table_singular>_id` เช่น `equipment_id`
- Timestamp มาตรฐาน: `created_at`, `updated_at` (DATETIME, default CURRENT_TIMESTAMP)
- Enum/lookup fields (เช่น `role`, `status`) ให้ใช้ ENUM หรือตาราง lookup แยก ไม่ hardcode string กระจัดกระจายในโค้ด

## Migration
- ไฟล์ migration อยู่ที่ `database/migrations/`
- ตั้งชื่อไฟล์แบบ `YYYY_MM_DD_HHMMSS_description.sql` เรียงตามลำดับเวลาที่รันจริง
- ทุก migration ต้อง idempotent เท่าที่ทำได้ (ใช้ `CREATE TABLE IF NOT EXISTS`)
- ห้ามแก้ไข migration ที่ commit ไปแล้วและมีคน apply แล้ว ให้สร้าง migration ใหม่แก้ไขแทน
- Seed ข้อมูลทดสอบอยู่ที่ `database/seeds/` แยกจาก migration โครงสร้าง

## Schema อ้างอิง
ดูตารางหลักที่ต้องมีในหัวข้อ 4 ของ `CLAUDE.md` — schema ออกแบบจากความรู้มาตรฐานงานสอบเทียบเครื่องมือ ไม่ใช่จากไฟล์ภาพตัวอย่าง Excel ที่เคยส่งให้ดูก่อนหน้านี้
