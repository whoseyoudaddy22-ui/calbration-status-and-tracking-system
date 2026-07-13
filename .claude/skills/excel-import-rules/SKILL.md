---
name: excel-import-rules
description: Rules and workflow for importing Excel/CSV data via PhpSpreadsheet into import_staging before committing to the real tables. Use when building or editing Module 4 (Import Excel/CSV).
---

# Excel/CSV Import Rules

## กติกาสำคัญที่สุด
**ต้องถามผู้ใช้เรื่อง column mapping ที่ต้องการจริงก่อนเริ่มเขียนโค้ด Module 4 ทุกครั้ง**
ห้ามใช้โครงสร้างคอลัมน์จากไฟล์ภาพตัวอย่าง Excel ที่ผู้ใช้เคยส่งให้ดูบนเว็บมาเป็นต้นแบบ schema หรือฟอร์ม import โดยพลการ (ดูกติกาข้อ 5 ใน CLAUDE.md)

## ขั้นตอน Import
1. อัปโหลดไฟล์ Excel/CSV → อ่านด้วย PhpSpreadsheet
2. Parse แถวข้อมูลลงตาราง `import_staging` ก่อนเสมอ (ห้ามเขียนลงตารางจริงตรงๆ)
3. Validate แต่ละแถว: ประเภทข้อมูล, ฟิลด์บังคับ (เช่น control number, วันที่สอบเทียบ), รูปแบบวันที่
4. แถวที่ error ต้องแสดงเลขแถว + เหตุผลที่ error ให้ผู้ใช้เห็นก่อน ไม่ silent skip
5. แสดงหน้า preview สรุปจำนวนแถวที่ผ่าน/ไม่ผ่าน ให้ผู้ใช้ยืนยันก่อนบันทึกจริง
6. เมื่อยืนยันแล้วจึงย้ายข้อมูลจาก `import_staging` ไปตารางจริง (`equipment`, `calibration_records`) แล้วเคลียร์ staging

## Error Handling
- ไม่ throw exception จนทั้งไฟล์ล้ม — เก็บ error ต่อแถวแล้วให้ดำเนินการแถวอื่นต่อ
- Log สรุปผล import (จำนวนสำเร็จ/ล้มเหลว) ไว้ตรวจสอบย้อนหลังได้
