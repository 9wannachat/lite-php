# แพ็กเกจ LitePHP สำหรับ production

[English](README.md)

ตรวจโปรไฟล์ใน RELEASE.json ก่อนคัดลอก ใช้ PHP 8.2 ขึ้นไปและเปิดส่วนขยายตามฟีเจอร์ที่แอปใช้

- **Standard** วางแพ็กเกจในโฟลเดอร์ส่วนตัวและตั้ง document root ไปที่ public/ ให้ PHP ประมวลผล public/index.php สำหรับ Nginx ดู nginx.conf.example ส่วน Apache ใช้ public/.htaccess ร่วมกับ mod_rewrite
- **Portable** คัดลอกโฟลเดอร์เข้าเว็บรูทเดิมได้หลังตั้งและยืนยันกฎป้องกันบนเว็บเซิร์ฟเวอร์ Apache ใช้ .htaccess ที่รากแพ็กเกจและกฎป้องกันใน public/.htaccess ต้องอนุญาตกฎ rewrite และ deny ใน virtual host สำหรับ Nginx ใช้ nginx.conf.example เมื่อวางในโฟลเดอร์ย่อย หรือ nginx-root.conf.example เมื่อวางที่ราก ปรับ path และ PHP-FPM upstream ให้ตรงเครื่อง หากยืนยัน allowlist ไม่ได้ ให้ใช้ standard และวางแอปในโฟลเดอร์ส่วนตัว

ตั้ง LITEPHP_HOSTS เป็นโดเมนโดยไม่ใส่พอร์ต ใช้ LITEPHP_BASE_PATH หากต้องระบุ mount path เอง แต่ละแอปควรใช้ LITEPHP_APP_ID หรือ mount path ที่แยกกัน ตั้ง LITEPHP_STORAGE_PATH ให้ชี้ไปที่โฟลเดอร์ส่วนตัวด้วย path เต็มและให้ PHP เขียนได้ เก็บ environment, ข้อมูลถาวร และ session นอกพื้นที่ที่เข้าจากเว็บได้ เปิด debug, gallery หรือตัวอย่างเฉพาะเมื่อจำเป็น

ตอนอัปเดต ให้เก็บ release และ hashed assets เดิมไว้ คัดลอก assets กับโค้ดก่อน แล้ววาง RELEASE.json เป็นไฟล์สุดท้าย เปิด maintenance ระหว่างคัดลอกบนระบบที่ใช้งานอยู่ หรือสลับ release ที่เตรียมไว้หากโฮสต์รองรับ สำรองข้อมูลก่อน migration ที่เสี่ยงและตรวจ schema ก่อนเลือก rollback โหมด manual เป็นค่าเริ่มต้นและจะไม่รัน migration อัตโนมัติ หากใช้ php lite migrate ให้กำหนด base path หรือ ID ให้ตรงกับแอป

ตรวจว่า URL หน้าแรกได้ HTTP 200, assets โหลดจาก mount เดียวกัน และ .env, bootstrap.php กับ storage เข้าไม่ได้จากเว็บ หากมี PHP CLI ใช้ php lite version ดูข้อมูลแพ็กเกจและ release ที่ติดตั้ง

แพ็กเกจรวม assets พร้อมใช้ ดู [เวอร์ชันและ checksum](ASSETS.json), [ประวัติการเปลี่ยนแปลง](CHANGELOG.th.md) และใบอนุญาตใน licenses/assets
