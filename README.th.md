# LitePHP

[English](README.md) · ไทย

LitePHP 1.2 เป็นเฟรมเวิร์ก PHP 8.2+ ขนาดเล็ก มี router, constructor injection, PDO, PHP templates และส่วนเสริมสำหรับ session และความปลอดภัย ใช้ PHP กับส่วนขยายตามฟีเจอร์ที่เปิดใช้ จึง deploy ได้โดยไม่ต้องติดตั้ง Composer, npm หรือ build frontend

## เริ่มใช้งาน

**Docker Compose** รันคำสั่งนี้จากโฟลเดอร์โปรเจกต์ แล้วเปิด <http://localhost:8080>

    docker compose up --build -d

**คัดลอกขึ้นเซิร์ฟเวอร์** คัดลอกโปรเจกต์ไปไว้ในโฟลเดอร์ส่วนตัวบนเครื่องที่มี PHP 8.2+ แล้วตั้ง document root ของ Apache หรือ Nginx ให้ชี้ไปที่โฟลเดอร์ public ดูวิธีจัดไฟล์สำหรับ shared hosting ที่กำหนด public_html ตายตัวได้ใน [คู่มือ deploy](docs/th/deployment.md)

**พัฒนาบนเครื่อง** ใช้เว็บเซิร์ฟเวอร์สำหรับพัฒนาที่มากับ PHP

    php -S 127.0.0.1:8080 -t public public/index.php

หน้าแรกเปิดได้ทันทีโดยไม่ต้องมีฐานข้อมูล ส่วนตัวอย่าง Notes ใช้ SQLite และเปิดได้ตาม [คู่มือติดตั้ง](docs/th/installation.md)

## เอกสารภาษาไทย

- [การติดตั้ง ตั้งค่า ตัวอย่าง และ CLI](docs/th/installation.md)
- [สถาปัตยกรรม](docs/th/architecture.md)
- [Frontend และ UI components](docs/th/frontend.md)
- [การพัฒนาด้วยเครื่องมือ AI](docs/th/ai-development.md)
- [Controller, HTTP, routing และ middleware](docs/th/routing.md)
- [PDO, model และการตรวจข้อมูล](docs/th/database.md)
- [View, session, การยืนยันตัวตน และความปลอดภัย](docs/th/security.md)
- [Deploy ด้วย Docker, Apache, Nginx และ shared hosting](docs/th/deployment.md)
- [คำสั่ง build](docs/th/build.md)
- [Build, release และการอัปเกรด](docs/th/releases.md)
- [การอัปเกรดฐานข้อมูล](docs/th/migrations.md)
- [ประวัติการเปลี่ยนแปลง](CHANGELOG.th.md)

## ตรวจสอบโปรเจกต์

    find . -name '*.php' -not -path './.git/*' -exec php -l {} \;
    php -l lite
    php tests/run.php

ชุดทดสอบใช้ PHP CLI พร้อม PDO SQLite และ Session หากต้องการทดสอบกับ MySQL, MariaDB หรือ PostgreSQL ให้เตรียมฐานข้อมูลทดสอบตาม [คู่มือฐานข้อมูล](docs/th/database.md)
