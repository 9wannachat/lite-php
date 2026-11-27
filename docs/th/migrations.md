# การเปลี่ยน schema ฐานข้อมูล

[English](../migrations.md)

เก็บไฟล์ JSON ตามลำดับใน database/migrations/ ที่อยู่นอกเว็บรูท และเก็บไฟล์ที่เคยใช้ไว้ในระบบควบคุมเวอร์ชัน การเปลี่ยนแม้แต่ช่องว่างทำให้ SHA-256 เปลี่ยน หากต้องแก้ schema ให้เพิ่ม migration ใหม่ ทุก worker ของแอปเดียวกันต้องใช้ไฟล์และ scope ชุดเดียวกัน ให้แอปคนละตัวแยกฐานข้อมูลหรือ schema และใช้ scope ต่างกัน

ตั้งชื่อไฟล์ตามลำดับ เช่น 20261128093000_create_projects.json ไฟล์ประกอบด้วย safety ที่เป็น safe หรือ manual, รายการ up ที่มีอย่างน้อยหนึ่ง operation และรายการ down ถ้า down ว่างจะ rollback ผ่านเครื่องมือไม่ได้ ดู [ตัวอย่าง JSON และชนิดข้อมูล](../migrations.md#write-a-migration)

    php lite migrate:status
    php lite migrate

Migration แบบ manual และการลบ schema ต้องระบุ SHA-256 ที่ผ่านการทบทวนและเลขอ้างอิงแผนกู้คืน ให้ทดสอบ backup และการกู้คืนก่อนอนุมัติ เครื่องมือตรวจ checksum และกำหนดให้ระบุเลขอ้างอิงแผน แต่ไม่ได้ตรวจว่ามี backup ที่ใช้ได้จริง

    php lite migrate:rollback --approve=20261128093000_create_projects:SHA256 --recovery-plan=OPS-123

แทน SHA256 ด้วยค่าเลขฐานสิบหกตัวเล็ก 64 ตัวจากไฟล์จริง รองรับ --approve หลายรายการสำหรับ batch เดียวกัน ผล status จะแยก migration ที่รอทำ ทำแล้ว ถูกแก้ไข หาย ข้อมูลผิดรูปแบบ ล้มเหลว หรือทำไม่จบ

## การอัปเกรดอัตโนมัติและการกู้คืน

ค่าเริ่มต้นคือ manual และ disabled จะปิดการ migrate อัตโนมัติ safe-auto รับเฉพาะไฟล์ที่จัดเป็น safe และอนุมัติด้วย checksum ตรงกัน รองรับการสร้างตาราง เพิ่มคอลัมน์ nullable ที่ไม่มีค่าเริ่มต้น และสร้าง index แบบ nonunique โหมด auto รองรับ operation แบบเพิ่มที่ระบบรู้จักเพิ่มเติม โดยยังต้องผ่านการทบทวน checksum ทั้งสองโหมดบล็อกการลบ schema และ migration แบบ manual

SQLite ล็อกผ่าน BEGIN IMMEDIATE ส่วน PostgreSQL ใช้ advisory lock และ transaction เมื่อ batch ล้มเหลว สองระบบนี้ย้อนการเปลี่ยนแปลงของ batch ได้ MySQL และ MariaDB ใช้ named lock และบันทึกความคืบหน้าลงฐานข้อมูล เพราะ DDL บางแบบ commit โดยอัตโนมัติ จึงอาจมีการเปลี่ยนแปลงเพียงบางส่วน ถ้า migration ล้มเหลวหรือหยุดไม่จบ ให้ตรวจ schema และแก้ไขหรือกู้คืนตามแผนก่อนบันทึกผล

    php lite migrate:resolve 20261128093000_create_projects reverted --approve=20261128093000_create_projects:SHA256 --recovery-plan=OPS-123

ใช้ผล applied เมื่อ schema ที่ต้องการจาก up มีครบ หรือใช้ reverted เมื่อกลับสู่สภาพก่อน up คำสั่งนี้บันทึกผลที่ผู้ดูแลตรวจแล้วโดยไม่รัน DDL ทดสอบแผนกู้คืนในสภาพแวดล้อมชั่วคราวก่อนใช้กับระบบจริง
