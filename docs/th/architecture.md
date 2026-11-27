# สถาปัตยกรรม

[English](../architecture.md) · [คู่มือภาษาไทย](../../README.th.md)

| โฟลเดอร์ | หน้าที่ |
|---|---|
| core/ | โมดูลเฟรมเวิร์กและ interface ของ middleware |
| app/ | Controller, service, model และ repository ของแอป |
| config/ | ค่าเริ่มต้นและการตั้งค่าการเชื่อมต่อ |
| routes/ | ประกาศ route |
| resources/ | PHP template และ schema ตัวอย่าง |
| storage/ | ไฟล์ที่แอปเขียนได้และเก็บแบบส่วนตัว |
| public/ | จุดเข้าเว็บและไฟล์ที่เปิดให้เข้าถึงได้ |
| cli/ | คำสั่งเสริมสำหรับผู้พัฒนา |
| tests/ | ชุดทดสอบที่ใช้ PHP โดยตรง |
| docs/ | คู่มือเฟรมเวิร์กและการ deploy |
| docker/ | ไฟล์ build คอนเทนเนอร์และการตั้งค่า PHP |

Bootstrap ลงทะเบียน autoloader แล้วสร้าง container, router และ application โดย autoloader จับคู่ namespace LitePHP กับ core และ App กับ app ตรวจตัวพิมพ์เล็กใหญ่ทุกส่วนของ path ปฏิเสธ symlink และรองรับ class map จากการตั้งค่าที่เชื่อถือได้

Container ใช้ชื่อคลาสหรือ factory closure เป็น binding ใช้ bind เมื่อต้องการ resolve ใหม่ ใช้ singleton เมื่อต้องการเก็บ instance ไว้ใช้ซ้ำ และใช้ instance เมื่อต้องการส่งออบเจ็กต์ที่สร้างแล้ว หาก constructor ระบุชนิดเป็นคลาสที่สร้างได้ container จะ resolve ให้เอง พารามิเตอร์ scalar ที่จำเป็น, union type และ dependency ที่ต้องตั้งค่าให้ระบุ factory

Global middleware ครอบการจับคู่ route และส่งคำขอ ส่วน middleware ของ route ครอบ controller โดย controller รับ Request และคืน Response ให้ service ดูแลกฎทางธุรกิจและให้ repository จัดการข้อมูล เพื่อให้ service ทำงานได้โดยไม่ผูกกับ PDO หรือ HTTP globals

จุดเข้าเว็บอ่านคำขอแล้วส่ง response ส่วน termination hook ทำงานหลังพยายามส่ง response แล้ว เมื่อเกิดข้อผิดพลาดใน production เฟรมเวิร์กบันทึกชื่อคลาส exception และส่งข้อความทั่วไป CLI ใช้ bootstrap เดียวกันและทำงานแยกจากวงจรคำขอเว็บ
