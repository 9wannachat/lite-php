# ประวัติการเปลี่ยนแปลง

[English](CHANGELOG.md) · [คู่มือภาษาไทย](README.th.md)

## 1.2.0

- เพิ่มคำสั่ง build เป็นโฟลเดอร์หรือ ZIP ประวัติ release ชื่อ asset แบบ hash และโปรไฟล์ portable
- เพิ่มนโยบาย migration ระบบตรวจ release และการแยกข้อมูลถาวรของแต่ละแอป

## 1.1.0

- เพิ่ม UI components แบบ PHP, assets พร้อมใช้จากเซิร์ฟเวอร์เดียวกัน และ gallery ที่เปิดได้ตามต้องการ
- เพิ่มชุดทดสอบเบราว์เซอร์และคำสั่งสร้าง ZIP จากรายการไฟล์ production ที่อนุญาต

## 1.0.0

- M0 เพิ่มโครงสร้างโปรเจกต์ เอกสารสถาปัตยกรรม และตัวรันชุดทดสอบ PHP
- M1 เพิ่ม autoloader แบบ PSR-4, bootstrap และ constructor injection
- M2 เพิ่มออบเจ็กต์ HTTP, กลุ่ม route, พารามิเตอร์ และการสร้าง URL
- M3 เพิ่มลำดับการทำงานของ middleware, การตอบข้อผิดพลาดใน production และ hook หลังส่ง response
- M4 เพิ่มการเชื่อมต่อ PDO, prepared statements, transaction, CRUD และการแบ่งหน้า
- M5 เพิ่มผลตรวจข้อมูลแบบมีโครงสร้างและ template ที่ใช้ PHP โดยตรง
- M6 เพิ่ม session, CSRF, การตรวจ Host, การตั้งค่า trusted proxy, การตรวจไฟล์อัปโหลด และ security headers
- M7 เพิ่มการยืนยันตัวตน แคชแบบไฟล์ การจำกัดอัตราคำขอ และบันทึกรายวัน
- M8 เพิ่ม CLI เสริมและคำสั่งสร้างคลาสแอปพลิเคชัน
- M9 เพิ่มไฟล์สำหรับ deploy ด้วย Apache, Nginx และ Docker Compose
- M10 เพิ่มคู่มือเฟรมเวิร์กและตัวอย่าง CRUD ด้วย SQLite ที่เปิดได้ตามต้องการ
