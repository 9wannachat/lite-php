# การ deploy

[English](../deployment.md) · [คู่มือภาษาไทย](../../README.th.md)

LitePHP ใช้ได้ทั้งแบบคัดลอกไฟล์และแบบสร้าง release บนเครื่องพัฒนาก่อนนำขึ้นเซิร์ฟเวอร์ เซิร์ฟเวอร์ใช้ PHP 8.2 ขึ้นไปกับส่วนขยายที่แอปต้องใช้ ไฟล์ frontend ที่รวมมาพร้อมใช้งานโดยไม่ต้องติดตั้ง Composer, Node.js, npm หรือ compile assets ส่วน Docker เป็นทางเลือก

## เลือกโปรไฟล์

| โปรไฟล์ | ตำแหน่งที่เว็บเซิร์ฟเวอร์เสิร์ฟ | ตัวอย่าง |
|---|---|---|
| Standard | โฟลเดอร์ public ที่แยกจากส่วนภายในของแอป | /srv/litephp/public ที่ example.com/ |
| Portable | โฟลเดอร์แอปภายในเว็บรูทเดิม พร้อมกฎที่เปิดให้เข้าถึงเฉพาะไฟล์สาธารณะ | /srv/www/crm ที่ example.com/crm/ |

เลือก Standard เมื่อกำหนด document root ได้ ใช้ Portable หลังเปิดและตรวจสอบกฎป้องกันด้านล่างแล้ว เก็บ framework, config, secrets, logs, sessions, ฐานข้อมูล และไฟล์อัปโหลดให้เป็นส่วนตัวในทั้งสองแบบ

## คัดลอกขึ้นเซิร์ฟเวอร์โดยตรง

คัดลอก app, config, core, routes, resources, public, storage และ database ถ้าแอปใช้ พร้อม bootstrap.php, ASSETS.json และใบอนุญาตใน licenses/assets คงโฟลเดอร์ public/assets ให้ครบ สามารถเว้น CLI, เครื่องมือพัฒนา, tests, คำสั่ง AI และ Git metadata ได้

สำหรับ Standard ให้วางแอปไว้นอกเว็บรูทอื่นและตั้ง virtual host ให้ชี้ไปที่ public สำหรับ Portable บน Apache ให้คัดลอก deployment/portable/.htaccess และ deployment/portable/index.php ไปที่โฟลเดอร์หลักของแอปด้วย ใช้ deployment/portable/public.htaccess แทน public/.htaccess แล้วเปิด AllowOverride ตามตัวอย่าง ส่วน Nginx ให้ติดตั้งกฎ location ก่อนเปิด URL ให้ผู้ใช้

## สร้าง release ก่อนคัดลอก

รันบนเครื่องพัฒนาแล้วคัดลอกผลลัพธ์ที่ตรวจแล้วขึ้นเซิร์ฟเวอร์

    php lite build --profile=portable
    php lite release:verify dist/litephp/

ค่าเริ่มต้นของโฟลเดอร์ผลลัพธ์คือ dist/litephp/ ใช้ --profile=standard หากต้องการแยก public ใช้ --output=PATH เพื่อเลือกโฟลเดอร์ใหม่ หรือ --zip เพื่อสร้าง ZIP เพิ่มโดยใช้ส่วนขยาย PHP Zip เมื่อ build ซ้ำให้เลือกตำแหน่ง output ใหม่

## Apache 2.4 กับ PHP-FPM

เปิด mod_dir, mod_rewrite, mod_proxy และ mod_proxy_fcgi พร้อม mod_headers สำหรับ cache headers ของ hashed assets จากนั้นปรับ path และ FastCGI listener ให้ตรงกับเครื่องจริง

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

Standard ใช้ public/.htaccess ส่วน Portable ต้องให้ Directory block ชี้ไปที่โฟลเดอร์แอป เช่น /srv/www/crm และให้ Apache ใช้ .htaccess ที่รากแอป ตัวเข้าเว็บที่รากแอปจะเรียก public/index.php ภายใน ใช้โฟลเดอร์ย่อยที่มีอยู่จริงหรือกำหนด Alias สำหรับ mount หาก path ที่ตรวจได้ต่างจาก URL จริง ให้ตั้ง LITEPHP_BASE_PATH สำหรับแอปนั้น ปิด directory listing และ MultiViews แล้วตรวจด้วย apachectl configtest

## Nginx กับ PHP-FPM

Standard ใช้ [nginx.conf.example](../../nginx.conf.example) ภายใต้ http context ปรับ server_name, listen, root และ fastcgi_pass ให้ตรงกับเครื่องจริง เปิด MIME type map สำหรับ CSS, JavaScript, SVG และ WOFF2 หากใช้ Unix socket ตั้ง fastcgi_pass เช่น unix:/run/php/php8.2-fpm.sock

Portable ใช้ [ตัวอย่างสำหรับ mounted path](../../deployment/portable/nginx.conf.example) ภายใน server block ปรับ mount, ตำแหน่งแอป, FastCGI upstream และ LITEPHP_BASE_PATH ให้ตรงกัน วาง regex สำหรับ assets และ path ส่วนตัวไว้ก่อน regex ทั่วไปที่จับ path เดียวกัน หากแอป Portable อยู่ที่รากโดเมนให้ใช้ [ตัวอย่างที่รากโดเมน](../../deployment/portable/nginx-root.conf.example) จากนั้นรัน nginx -t ก่อน reload

## Shared hosting ที่กำหนด public_html ตายตัว

หากโฮสต์ตรวจสอบกฎ Portable ไม่ได้ ให้ใช้ Standard โดยวางแอปในโฟลเดอร์ส่วนตัวข้าง public_html เช่น /home/account/litephp แล้วคัดลอกเฉพาะไฟล์ใน public รวม .htaccess และ assets ไปยัง public_html แก้ require ใน public_html/index.php ให้ชี้ไปที่ path แบบเต็มของ bootstrap.php ส่วนตัว สำหรับ build ที่มีการตรวจ checksum ให้แก้ entry point ก่อนแพ็กและสร้าง checksum ตรวจว่าโฮสต์ใช้ PHP 8.2 ขึ้นไปและบังคับใช้กฎ rewrite

## Base path และข้อมูลถาวร

ตั้ง LITEPHP_HOSTS ให้ตรงกับโดเมน หากเซิร์ฟเวอร์ส่ง script path ที่ตรวจจับไม่ได้ ให้กำหนด LITEPHP_BASE_PATH เช่น /crm หรือ /apps/hrm แล้วคงค่านี้ไว้ระหว่างอัปเดต เพื่อให้ลิงก์และ session cookie อยู่ในขอบเขตเดิม

ใช้ LITEPHP_APP_ID ที่ไม่ซ้ำ และตั้ง LITEPHP_STORAGE_PATH แบบเต็มให้แต่ละแอปแยกกัน เก็บ config และ secrets ใน environment ของโฮสต์ ให้เฉพาะ PHP ของแอปนั้นเขียน SQLite และโฟลเดอร์ session ได้ Cookie ของแอปที่รากโดเมนอาจถูกส่งไปยัง path ย่อยด้วย ชื่อ cookie ที่ต่างกันป้องกันไม่ให้แต่ละแอปอ่าน session ของอีกแอป

## อัปเดตอย่างปลอดภัย

1. สำรอง release และข้อมูลถาวร วางแผนกู้คืนก่อน migration และเปิด maintenance ถ้าการอัปเดตต้องหยุดบริการหรือมีความเข้ากันไม่ได้
2. ถ้าโฮสต์รองรับการสลับ release directory แบบอะตอม ให้เตรียม release ใหม่บนระบบไฟล์เดียวกัน หากคัดลอกไฟล์ ให้คัดลอก hashed assets รุ่นใหม่โดยคงไฟล์เดิมก่อน
3. คัดลอกหรือสลับไฟล์ runtime แล้วเผยแพร่ RELEASE.json เป็นไฟล์สุดท้ายสำหรับ workflow แบบคัดลอก เก็บ environment, storage, uploads, ฐานข้อมูล และ session ที่ใช้งานอยู่
4. ตรวจ release ใหม่ก่อนเปิดรับ traffic หรือเก็บกวาด hashed assets เดิม รักษาไฟล์เก่าให้นานพอที่หน้าเดิมจะยังโหลดได้ และเก็บ release ที่ใช้งานได้ไว้สำหรับกู้คืน

Hashed assets ใช้ immutable cache หนึ่งปี ส่วน direct deployment เพิ่ม query เวอร์ชันให้ assets ที่ไม่มี hash ในชื่อ และตัวอย่างเซิร์ฟเวอร์กำหนดให้ตรวจความสดใหม่ HTML สาธารณะใช้การตรวจความสดใหม่ ส่วนหน้าที่ล็อกอินหรือมีข้อมูลอ่อนไหวควรใช้ no-store หากแอปเพิ่ม service worker ให้ใช้ release ID เป็นส่วนหนึ่งของชื่อ cache และเก็บ cache เดิมไว้จน client เก่าย้ายรุ่น LitePHP ไม่ได้ติดตั้ง service worker ให้

หากปิดการตรวจ timestamp ของ OPcache ให้ reload PHP-FPM หรือทำตามวิธี invalidate ของผู้ให้บริการหลังสลับ release การเรียก opcache_reset จาก CLI อาจไม่ล้าง cache ของ PHP-FPM ที่รันแยกกัน

## Docker Compose

    docker compose config -q
    docker compose up --build -d
    docker compose ps

โดยค่าเริ่มต้น Nginx เปิดที่ loopback <http://localhost:8080> และ PHP-FPM อยู่ในเครือข่ายส่วนตัว ข้อมูลใน storage volume อยู่ต่อหลัง build หรือ docker compose down หากเปิดให้เข้าจากเครือข่ายให้ใช้ TLS reverse proxy และตั้ง LITEPHP_HOSTS

## ตรวจหลัง deploy

เปิดหน้าแรก, asset, route ที่ไม่มีอยู่ และ path ภายใน เช่น /.env, /bootstrap.php, /RELEASE.json และ /storage/ หน้าแรกและ assets ต้องเปิดได้ ส่วนไฟล์ภายในควรถูกปฏิเสธด้วย 403 หรือ 404 หากเปิดตัวอย่าง Notes บนเครื่องทดสอบ ให้ลองสร้าง แก้ไข และลบข้อมูล พร้อมตรวจ cookie และ URL redirect ที่ path ของแอป

เครื่องพัฒนาที่มี Docker และ Python 3 สามารถทดสอบ source ที่คัดลอก หรือ output ที่ build ใหม่ทั้งสองโปรไฟล์

    sh tests/deployment.sh
    sh tests/deployment.sh /path/to/standard /path/to/portable

ชุดทดสอบใช้ Apache และ Nginx ตรวจ Standard ที่รากโดเมนร่วมกับ Portable สองแอปที่ path ย่อย ครอบคลุม assets, ขอบเขต session, CSRF, redirect, CRUD และการบล็อกไฟล์ส่วนตัว
