# Build, release และการอัปเกรด

[English](../releases.md)

ดู [คำสั่ง build และตรวจแพ็กเกจ](build.md) สำหรับสร้างโฟลเดอร์พร้อม deploy หรือ ZIP.

## นำ release ขึ้นเซิร์ฟเวอร์

อ่าน [คู่มือ deploy](deployment.md) ก่อนคัดลอก ตั้ง LITEPHP_STORAGE_PATH เป็น path แบบเต็มของพื้นที่ส่วนตัวที่ PHP เขียนได้ เก็บค่า production, secrets, ฐานข้อมูล, session, logs และ uploads แยกจาก release กำหนด LITEPHP_APP_ID ให้คงที่ โดยเฉพาะเมื่อใช้ CLI หรือแชร์ฐานข้อมูลกับหลายแอป

1. ตรวจแพ็กเกจและเตรียม backup รวมถึงแผนกู้คืนก่อนอนุมัติ migration
2. หากทำได้ ให้แตก release ไปโฟลเดอร์ใหม่แล้วสลับ document root ในจังหวะที่กำหนด หากอัปเดตในตำแหน่งเดิม ให้เปิด LITEPHP_MAINTENANCE=1 ตลอดการคัดลอก
3. คัดลอก hashed assets ใหม่ก่อนและเก็บ assets รุ่นเดิมที่อาจยังมีผู้เรียกใช้ ตัวสร้างจะเก็บ assets ที่ใช้งานจาก build ก่อนหน้าได้ถึงสองรุ่น หากโฟลเดอร์เหล่านั้นยังอยู่
4. คัดลอกโค้ดและ templates จากนั้นวาง RELEASE.json เป็นไฟล์สุดท้ายด้วยการ rename ในระบบไฟล์เดียวกัน ห้ามทับข้อมูลถาวร รับไฟล์ release จากแหล่งที่เชื่อถือได้ เพราะ checksum ตรวจความสมบูรณ์ของไฟล์ได้แต่ยืนยันผู้เผยแพร่ไม่ได้
5. หากใช้ manual ให้รัน migration ที่ตรวจแล้วก่อนปิด maintenance จากนั้นทดสอบผ่าน HTTP แล้วตรวจสถานะที่ storage/.litephp/installed.json หรือใช้ php lite version หากเปิดใช้ CLI บนเครื่องนั้น

การคัดลอก source โดยตรงรองรับการตรวจ release เมื่อกำหนด LITEPHP_RELEASE_ID และ LITEPHP_APP_VERSION โดยเปลี่ยน ID ทุกครั้งที่ตั้งใจอัปเดต หากไม่กำหนด ID ระบบยังปรับ URL assets ตามเนื้อหาและข้ามขั้นตอนเปิดใช้ release

## Migration และการกู้คืน

LITEPHP_MIGRATION_MODE มี manual, safe-auto, auto และ disabled ค่า default คือ manual ซึ่งให้ผู้ดูแลจัดการ migration ที่ค้างก่อนเปิด release โหมด disabled ข้ามการตรวจ migration ทั้งสองโหมดอัตโนมัติต้องใช้ checksum ที่ทบทวนแล้ว และปฏิเสธคำสั่งที่ทำลายข้อมูล ดู [คู่มือ migration](migrations.md)

ตั้ง LITEPHP_MIGRATION_APPROVALS เป็น path แบบเต็มของ JSON ส่วนตัวที่จับคู่ migration ID กับ SHA-256 ใช้ LITEPHP_RECOVERY_PLAN อ้างถึงขั้นตอนกู้คืนที่อนุมัติแล้วโดยเก็บรหัสผ่านและข้อมูล backup แยกไว้ หากมีหลาย instance ของแอปเดียวกันให้ใช้ app ID เดียวกัน Lock ของฐานข้อมูลจะคุมการรัน migration ส่วน lock ของ release จะใช้ร่วมกันเมื่อใช้พื้นที่เก็บสถานะเดียวกัน

เมื่ออัปเกรดล้มเหลว ระบบจะตอบ 503 และเก็บรุ่นที่ติดตั้งก่อนหน้า ตรวจความครบถ้วนของไฟล์และสถานะ migration ก่อนกู้คืน แล้วเปลี่ยน LITEPHP_UPGRADE_RETRY เป็นค่าใหม่เพื่อลอง release เดิมอีกครั้ง หากต้องย้อนโค้ดอย่างตั้งใจ ให้ตั้ง LITEPHP_ROLLBACK_RELEASE_ID เป็น ID ของแพ็กเกจที่จะใช้ และถอนค่านี้หลังเสร็จ การย้อนโค้ดไม่มีผลย้อนฐานข้อมูล ให้ใช้แผนกู้คืนฐานข้อมูลแยกต่างหาก

## การแคช

Build ใช้ชื่อ asset ตาม hash ของเนื้อหา ส่วน direct deployment ใช้ค่าเวอร์ชันใน query ของ URL ตัวอย่าง config ให้ไฟล์แบบ hashed มี immutable หนึ่งปี และให้หน้า HTML สาธารณะ revalidate คำตอบที่ใช้ session หรือข้อมูลยืนยันตัวตนใช้ private, no-store

ใช้ UpgradeManager::cacheNamespace() สำหรับ route, config, view หรือ asset cache ที่ framework สร้าง เมื่อ release เปลี่ยน cache จะใช้ namespace ใหม่โดยเก็บข้อมูลแอปไว้ หากแอปมี service worker ให้แยก static cache ตาม release ID และไม่เก็บ response ที่ยืนยันตัวตน ส่วน PHP OPcache ให้เปิด timestamp validation หรือ reload worker ของ PHP-FPM หรือ Apache ตาม config หลังสลับโค้ด
