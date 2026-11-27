# การ deploy

[English](../deployment.md) · [คู่มือภาษาไทย](../../README.th.md)

LitePHP deploy ได้ทั้งด้วย Docker Compose และด้วยการคัดลอกโปรเจกต์ไปยังเว็บเซิร์ฟเวอร์ที่มี PHP 8.2 ขึ้นไป ทั้งสองแบบใช้โฟลเดอร์ public เป็น document root ให้ PHP เขียนได้เฉพาะ storage และโฟลเดอร์ session ที่ตั้งไว้ ใช้ HTTPS เมื่อต้องรับข้อมูลเข้าสู่ระบบ

## Docker Compose

รันจากโฟลเดอร์โปรเจกต์

    docker compose config -q
    docker compose up --build -d
    docker compose ps

เปิด <http://localhost:8080> โดยค่าเริ่มต้น Nginx เปิดพอร์ตเฉพาะ loopback ส่วน PHP-FPM อยู่ในเครือข่ายภายในของ Compose อิมเมจ Nginx มีเฉพาะไฟล์จาก public และอิมเมจ PHP รองรับ PDO SQLite, MySQL และ PostgreSQL ข้อมูลใน volume ชื่อ storage จะอยู่ต่อเมื่อ build อิมเมจใหม่

เมื่อต้องเปิดให้เข้าจากเครือข่าย ให้ตั้ง reverse proxy พร้อม TLS และระบุโดเมนจริงใน LITEPHP_HOSTS ใช้ docker compose down เพื่อหยุดบริการโดยเก็บ volume ไว้ ดูวิธีเปิดตัวอย่าง SQLite ใน [คู่มือติดตั้ง](installation.md)

## คัดลอกโปรเจกต์ขึ้น Apache หรือ Nginx

1. คัดลอกโปรเจกต์ไปยังโฟลเดอร์ส่วนตัว เช่น /srv/litephp
2. ตั้ง document root เป็น /srv/litephp/public แล้วกำหนดให้เว็บเซิร์ฟเวอร์ส่ง index.php ให้ PHP ประมวลผล
3. เปิดส่วนขยาย PHP ตามฟีเจอร์ที่แอปใช้ ตั้ง LITEPHP_HOSTS ให้ตรงกับโดเมน และตรวจสิทธิ์เขียน storage หากแอปใช้ฐานข้อมูล ให้เตรียม schema และตั้งค่า PDO ตาม [คู่มือฐานข้อมูล](database.md)
4. เปิดหน้าแรกและตรวจ URL ภายในตามหัวข้อท้ายหน้านี้

การติดตั้งแบบนี้ไม่ต้องใช้ Docker, Composer หรือ npm

### Apache 2.4 กับ PHP-FPM

เปิด mod_dir, mod_rewrite, mod_proxy และ mod_proxy_fcgi แล้วปรับ path, port และ FastCGI listener ใน virtual host ให้ตรงกับเครื่องจริง

    <VirtualHost *:8080>
        ServerName localhost
        DocumentRoot "/srv/litephp/public"
        <Directory "/srv/litephp/public">
            Options SymLinksIfOwnerMatch
            AllowOverride FileInfo Indexes Options=Indexes,MultiViews
            Require all granted
        </Directory>
        <Files "index.php">
            SetHandler "proxy:fcgi://127.0.0.1:9000"
        </Files>
    </VirtualHost>

ไฟล์ public/.htaccess ส่ง route ของแอปไปยัง index.php และบล็อกไฟล์ซ่อนกับ PHP path อื่น ๆ ใช้ apachectl configtest ตรวจ config ก่อน reload จัดสิทธิ์ไฟล์ให้เหมาะกับผู้ใช้ที่รัน PHP-FPM และใช้ PHP CLI รุ่นเดียวกันเมื่อต้องรันคำสั่งของโปรเจกต์

### Nginx กับ PHP-FPM

ใช้ [nginx.conf.example](../../nginx.conf.example) ภายใต้ http context ของ Nginx ปรับ root, server_name, listen และ FastCGI upstream ให้ตรงกับเครื่องจริง หาก PHP-FPM ใช้ Unix socket ให้ตั้ง fastcgi_pass เช่น unix:/run/php/php8.2-fpm.sock จากนั้นตรวจด้วย nginx -t ก่อน reload

## Shared hosting ที่กำหนด public_html ตายตัว

1. วางโปรเจกต์ไว้นอก public_html เช่น /home/account/litephp
2. คัดลอกเฉพาะ **ไฟล์ภายใน** public รวมถึง .htaccess ไปยัง /home/account/public_html
3. ใน public_html/index.php เปลี่ยนคำสั่ง require ให้ชี้ไปที่ bootstrap.php ด้วย path แบบเต็ม

       $app = require '/home/account/litephp/bootstrap.php';

4. เลือก PHP 8.2 ขึ้นไปและตรวจว่าโฮสต์รองรับกฎ rewrite ใน .htaccess ตั้งโดเมนใน LITEPHP_HOSTS ผ่าน environment ของโฮสต์ หากโฮสต์ไม่มีช่องให้ตั้ง environment ให้แก้ค่าเริ่มต้นของ hosts ใน config/app.php ที่อยู่ในโฟลเดอร์ส่วนตัว

ให้เก็บ .env, bootstrap.php, core, app, config, routes และ storage ไว้นอก public_html เสมอ

## ตรวจหลัง deploy

เปิดหน้าแรกและตรวจว่าได้ HTTP 200 จากนั้นลองเปิด route ที่ไม่มีอยู่ รวมถึง /.env และ /bootstrap.php ซึ่งควรได้ HTTP 404 หากเปิดตัวอย่าง Notes ให้ลองสร้าง แก้ไข และลบโน้ตผ่านฟอร์ม เพื่อตรวจว่า PHP เขียนฐานข้อมูลได้

## ZIP สำหรับ production

สร้างแพ็กเกจบนเครื่องพัฒนาที่มี PHP และส่วนขยาย Zip

    php tools/release/build.php

ไฟล์ที่ได้คือ dist/litephp-1.1.0.zip พร้อม SHA-256 ในผลคำสั่ง ตัวสร้างตรวจ checksum ของ assets ก่อนแพ็ก แตก ZIP ในโฟลเดอร์ส่วนตัว และให้ Apache หรือ Nginx ชี้ไปที่ public ตาม README ในแพ็กเกจ เครื่อง production ใช้ PHP และส่วนขยายที่แอปต้องใช้ โดยไม่ต้องใช้ PHP Zip, Docker, Node, npm, การ compile assets หรือ CDN

เครื่องพัฒนาที่มี Docker, unzip และ Python 3 สามารถรัน sh tools/release/smoke.sh dist/litephp-1.1.0.zip เพื่อตรวจ ZIP ที่แตกใหม่บน Apache และ Nginx สคริปต์ใช้คอนเทนเนอร์ชั่วคราวเพื่อทดสอบ
