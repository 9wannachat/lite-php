# แพ็กเกจ LitePHP สำหรับ production

[English](README.md)

1. แตก ZIP ไปยังโฟลเดอร์ส่วนตัว ตั้ง document root ของ Apache หรือ Nginx ให้ชี้ไปที่ public และให้ PHP 8.2 ขึ้นไปประมวลผล public/index.php
2. ตั้ง LITEPHP_HOSTS เป็นโดเมนที่อนุญาตโดยไม่ใส่พอร์ต ใช้ค่าเริ่มต้นที่ปิด debug, gallery และตัวอย่าง หากใช้ session ให้ใช้ HTTPS และเปิด secure cookies
3. ให้ PHP worker เขียน storage และโฟลเดอร์ session ที่ตั้งไว้ เปิดส่วนขยาย PHP เท่าที่แอปใช้ ฐานข้อมูลและ PDO driver จำเป็นเมื่อแอปใช้ฐานข้อมูล
4. ตรวจว่า GET / ได้ HTTP 200, /assets/app.css ตอบเป็น stylesheet และ /ui, /.env กับ /bootstrap.php ได้ HTTP 404

สำหรับ Apache ให้เปิด mod_rewrite และใช้ public/.htaccess สำหรับ Nginx ให้ปรับ nginx.conf.example ให้ตรงกับ PHP-FPM ของเครื่อง หากโฮสต์กำหนด public_html ให้คัดลอกเฉพาะไฟล์จาก public ไปไว้ใน public_html และแก้ require ใน index.php ให้เรียก bootstrap.php ในโฟลเดอร์ส่วนตัวด้วย path แบบเต็ม

แพ็กเกจรวม assets ที่พร้อมเสิร์ฟจากเว็บเดียวกัน ใช้ PHP และเว็บเซิร์ฟเวอร์เพื่อ deploy ได้เลย ดู [เวอร์ชันและ checksum](ASSETS.json), [รายการเปลี่ยนแปลง](CHANGELOG.th.md) และใบอนุญาตใน licenses/assets
