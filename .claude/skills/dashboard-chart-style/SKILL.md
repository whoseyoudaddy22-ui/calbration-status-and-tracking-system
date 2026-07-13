---
name: dashboard-chart-style
description: Shared color palette and chart style conventions using Chart.js so every dashboard page looks like one consistent system. Use when building or editing Module 5 (dashboard and summary charts).
---

# Dashboard & Chart Style

## หลักการ
- ทุกกราฟในระบบใช้ Chart.js เวอร์ชันเดียวกัน โหลดจากไฟล์เดียวที่แชร์กันทุกหน้า (ไม่ inline config ซ้ำๆ)
- กำหนดชุดสีมาตรฐานไว้ที่เดียว (เช่น `public/assets/js/chart-theme.js`) แล้ว import ใช้ทุกหน้า ไม่ hardcode สีแยกแต่ละกราฟ

## ความหมายของสีตามสถานะ (ให้สอดคล้องกันทุกหน้า)
- เขียว = ปกติ / ยังไม่ใกล้ครบกำหนด
- เหลือง/ส้ม = ใกล้ครบกำหนด (อยู่ในช่วง threshold แจ้งเตือน)
- แดง = เกินกำหนด / หมดอายุการสอบเทียบแล้ว
- เทา = ไม่มีข้อมูล / ยังไม่เคยสอบเทียบ

## แนวทางกราฟ
- กราฟสรุปจำนวนเครื่องมือตามสถานะ: ใช้ doughnut/pie chart
- แนวโน้มตามช่วงเวลา: ใช้ bar หรือ line chart
- Responsive ทุกกราฟ (`responsive: true, maintainAspectRatio: false`) และมี legend/tooltip ที่อ่านง่าย
