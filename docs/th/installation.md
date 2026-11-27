# การติดตั้ง

[English](../installation.md) · [คู่มือภาษาไทย](../../README.th.md)

คัดลอกโปรเจกต์ไว้ในโฟลเดอร์ส่วนตัวแล้วตั้งเว็บเซิร์ฟเวอร์ให้เสิร์ฟโฟลเดอร์ public ดู [คู่มือ deploy](deployment.md) สำหรับ Docker หรือเว็บเซิร์ฟเวอร์จริง หากพัฒนาบนเครื่องให้รันคำสั่งนี้จากโฟลเดอร์โปรเจกต์

    php -S 127.0.0.1:8080 -t public public/index.php

ใช้ PHP 8.2 ขึ้นไป หน้าแรกใช้ความสามารถมาตรฐานของ PHP รวมถึง JSON, Reflection และ SPL เปิด PDO และ driver ที่ตรงกับฐานข้อมูลเมื่อใช้ฟีเจอร์ฐานข้อมูล โดย MariaDB ใช้ PDO MySQL เปิด Session สำหรับการยืนยันตัวตนและ CSRF, Fileinfo สำหรับตรวจไฟล์อัปโหลด และ Tokenizer เมื่อใช้ CLI สร้างคลาส หากเปิด Mbstring การตรวจความยาวข้อความจะนับอักขระ UTF-8 แทนจำนวนไบต์

## การตั้งค่า

PHP อ่านตัวแปรจาก environment ของ process ให้ตั้งค่าผ่าน shell หรือ config ของ PHP-FPM ส่วน Docker Compose อ่าน .env ในโปรเจกต์แล้วส่งเฉพาะตัวแปรที่ระบุใน compose.yaml เก็บข้อมูลลับไว้นอก web root และระบบควบคุมเวอร์ชัน

| ตัวแปร | ค่าเริ่มต้น | การใช้งาน |
|---|---|---|
| LITEPHP_HOSTS | localhost,127.0.0.1,[::1] | รายชื่อ Host ที่อนุญาต คั่นด้วยจุลภาคและเว้นส่วน port |
| LITEPHP_SECURE_COOKIES | 1 | ใช้ 0 สำหรับพัฒนาด้วย HTTP บนเครื่อง และใช้ 1 สำหรับ HTTPS |
| LITEPHP_DEBUG | 0 | ใช้ 1 เพื่อดูรายละเอียด exception บนเครื่องพัฒนาส่วนตัว |
| LITEPHP_EXAMPLE_NOTES | 0 | ใช้ 1 เพื่อเปิดตัวอย่าง CRUD บนเครื่อง ซึ่งไม่มีระบบล็อกอิน |
| LITEPHP_DATABASE_DSN | sqlite:storage/app.sqlite | PDO DSN โดยค่าเริ่มต้นใช้ path แบบเต็มภายในโปรเจกต์ |
| LITEPHP_DATABASE_USER | ไม่กำหนด | ชื่อผู้ใช้ PDO |
| LITEPHP_DATABASE_PASSWORD | ไม่กำหนด | รหัสผ่าน PDO |
| LITEPHP_PORT | 8080 | พอร์ตบนเครื่อง host ที่ Docker Compose เปิด |

## ตัวอย่าง Notes ด้วย SQLite

สร้าง schema แล้วเปิด route ตัวอย่างด้วยคำสั่งต่อไปนี้

    php -r '$app = require "bootstrap.php"; $app->container->get(LitePHP\Database\Database::class)->query(file_get_contents("resources/notes.sql"));'
    LITEPHP_EXAMPLE_NOTES=1 LITEPHP_SECURE_COOKIES=0 php -S 127.0.0.1:8080 -t public public/index.php

เปิด <http://localhost:8080/notes> แล้วลองสร้าง แก้ไข และลบโน้ต

หากใช้ Docker ให้เปิด route แล้วสร้าง schema ใน volume ด้วยผู้ใช้เดียวกับ worker ของ PHP-FPM

    LITEPHP_EXAMPLE_NOTES=1 LITEPHP_SECURE_COOKIES=0 docker compose up --build -d
    docker compose exec -T --user www-data php php -r '$app = require "bootstrap.php"; $app->container->get(LitePHP\Database\Database::class)->query(file_get_contents("resources/notes.sql"));'

## CLI

    php lite about
    php lite doctor
    php lite route:list
    php lite create:controller AccountController
    php lite create:model Account
    php lite create:service BillingService
    php lite create:middleware AuditMiddleware
    php lite create:validator AccountValidator

คำสั่ง create สร้างไฟล์ PHP ใต้ app และจะหยุดหากมีไฟล์ชื่อนั้นอยู่แล้ว สำหรับ model ชื่อตารางตั้งต้นมาจากชื่อคลาสตัวพิมพ์เล็ก เปลี่ยนค่าคงที่ TABLE ให้ตรงกับ schema จริง และใช้เครื่องมือฐานข้อมูลที่ใช้อยู่เมื่อปรับ schema
