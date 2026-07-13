---
name: git-commit-convention
description: Commit message format (feat/fix/chore) and rules about when it's allowed to push to the remote. Use before every git commit or push in this project.
---

# Git Commit Convention

## รูปแบบ commit message
- `feat: ...` — เพิ่มฟีเจอร์ใหม่ (เช่น `feat: core CRUD API`)
- `fix: ...` — แก้บั๊ก
- `chore: ...` — งานเชิงโครงสร้าง ไม่ใช่ feature/fix ตรงๆ (เช่น `chore: initial project scaffold`)
- เขียนเป็นประโยคสั้น อธิบายว่าทำอะไร ไม่ต้องยาว

## เงื่อนไขก่อน commit
- Commit ทันทีเมื่อแต่ละ Module ใน WBS ทดสอบผ่านแล้ว (local เท่านั้น)
- ห้าม commit ไฟล์ที่มีข้อมูลลับ (`.env`, token, password) — ต้องอยู่ใน `.gitignore` เสมอ

## เงื่อนไขก่อน push
- **ห้าม push จนกว่าผู้ใช้จะสั่งชัดเจนว่า "push ได้"**
- ผูก remote และ push จริงทำเฉพาะตอน Module 8 (Polish, Docs, Final Push) เท่านั้น ตามหัวข้อ 9 ของ `CLAUDE.md`
- Remote: `https://github.com/whoseyoudaddy22-ui/calbration-status-and-tracking-system`
