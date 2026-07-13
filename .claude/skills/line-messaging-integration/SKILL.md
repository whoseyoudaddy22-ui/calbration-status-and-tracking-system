---
name: line-messaging-integration
description: How to call the LINE Messaging API (Push Message) for due-date alerts, and how to store the channel access token safely. Use when building or editing Module 6 (notification system).
---

# LINE Messaging Integration

## สำคัญ
- ใช้ **LINE Messaging API (Push Message)** เท่านั้น — **ห้ามใช้ LINE Notify** เพราะถูกยกเลิกบริการไปแล้วตั้งแต่ 31 มี.ค. 2025
- เก็บ `LINE_CHANNEL_ACCESS_TOKEN` ใน `.env` เท่านั้น ห้าม hardcode ในโค้ด ห้าม commit ค่าจริงลง git

## แนวทางเรียกใช้งาน
- Endpoint: `POST https://api.line.me/v2/bot/message/push`
- Header: `Authorization: Bearer {LINE_CHANNEL_ACCESS_TOKEN}`, `Content-Type: application/json`
- Body: `{ "to": "<userId หรือ groupId>", "messages": [{ "type": "text", "text": "..." }] }`
- เรียกผ่าน service class เฉพาะ เช่น `src/services/LineMessagingService.php` ห้ามยิง HTTP request กระจัดกระจายในหลาย controller

## การกันแจ้งซ้ำ
- ทุกครั้งที่ส่งสำเร็จ ให้บันทึกลงตาราง `notification_log` (equipment_id, วันที่แจ้ง, ประเภทการแจ้งเตือน)
- ก่อนส่งใหม่ ตรวจสอบ `notification_log` ว่าเคยแจ้งรายการนี้ในรอบ threshold เดียวกันไปแล้วหรือยัง
