# View, session และความปลอดภัย

[English](../security.md) · [คู่มือภาษาไทย](../../README.th.md)

เรียก View::render() ด้วยชื่อ template ที่กำหนดจากโค้ดและอาร์เรย์ข้อมูล Template ทำงานเป็น PHP และมีตัวช่วยในตัวแปร $view ให้ใช้ escape() เมื่อแสดงข้อความใน HTML หรือค่าภายใน attribute ที่ครอบด้วยเครื่องหมายคำพูด

    <h1><?= $view->escape($title) ?></h1>
    <?= $view->partial('footer') ?>

ใช้ layout() เลือก template หลัก ใช้ section() และ end() จับ output ของส่วนที่ตั้งชื่อ แล้วเรียก yield() เพื่อแสดงใน layout หากไม่กำหนดส่วน content ระบบจะใช้ output ของหน้า ส่วนที่ render แล้วและ partial เป็น HTML ที่สร้างโดย template ของแอป สำหรับ URL, CSS หรือ JavaScript ให้เข้ารหัสข้อมูลตามบริบทนั้นโดยเฉพาะ

## Session และการยืนยันตัวตน

Session เริ่มเมื่อถูกเรียกใช้ครั้งแรก ใช้ strict mode สำหรับ session ID และตั้ง cookie เป็น HttpOnly, Secure และ SameSite=Lax โดยค่าเริ่มต้น Session หมดอายุหลังไม่มีกิจกรรม 30 นาที ใช้ flash() กับ pullFlash() สำหรับข้อความครั้งเดียว และใช้ close() เพื่อปล่อย session lock ก่อนเริ่มงานที่ใช้เวลานาน Template::flash() คืนข้อความที่ escape แล้ว

สร้างแฮชรหัสผ่านด้วย Security\Passwords::hash() และเก็บใน repository ผู้ใช้ ส่ง ID, รหัสผ่านที่กรอก และแฮชที่บันทึกไว้ให้ Auth::login() การล็อกอินสำเร็จและการออกจากระบบจะเปลี่ยน session ID ผูก Auth\RequireAuth กับ route ที่ต้องล็อกอิน แล้วให้แอปค้นหาผู้ใช้และตรวจสิทธิ์ตามกฎของแอป

ผูก Security\Csrf กับ route บนเบราว์เซอร์ที่เปลี่ยนข้อมูล ใส่ csrfField() ในฟอร์ม หรือส่ง token ผ่าน X-CSRF-Token ให้ GET, HEAD และ OPTIONS ใช้สำหรับคำขอที่ไม่เปลี่ยนสถานะ

## การป้องกันคำขอและไฟล์

- ตั้ง LITEPHP_HOSTS ให้ตรงกับโดเมนที่ deploy และเชื่อถือ forwarding header เฉพาะจาก IP ของ proxy ที่กำหนดไว้
- Response มี Content Security Policy แบบ same-origin โดยค่าเริ่มต้น ใช้ HTTPS และตั้งนโยบายการเชื่อมต่อที่ reverse proxy
- ใช้ Security\RateLimit ร่วมกับ FileCache ส่วนตัวเพื่อจำกัดจำนวนคำขอในช่วงเวลาคงที่ ตั้ง scope และเพดานตาม endpoint การประสานงานผ่านแคชแบบไฟล์ใช้ได้บนระบบไฟล์ที่แชร์ร่วมกัน
- ตรวจอัปโหลดด้วย Security\Upload::validate() ตั้งชื่อไฟล์จากแอป แล้วใช้ move_uploaded_file() ย้ายไฟล์ที่ผ่านการตรวจไปพื้นที่ส่วนตัว การตรวจ MIME เป็นเพียงส่วนหนึ่งของการตรวจไฟล์
- ใช้ Security\Path::existingFile() ตรวจ path ภายใต้โฟลเดอร์หลักที่เชื่อถือได้ และแยกพื้นที่อัปโหลดจากโค้ดกับ template
- เก็บค่าที่เข้ารหัสเป็น JSON ได้ใน FileCache แต่ละรายการมี TTL การเขียนใช้ lock และเปลี่ยนชื่อไฟล์แบบอะตอมมิก ล้างไฟล์หมดอายุเป็นระยะ
- ใช้ Logging\Logger ในโฟลเดอร์ส่วนตัวที่เขียนได้ ระบบบันทึก JSON รายวันตาม UTC และปิดบังค่าใน context ที่ใช้คีย์อ่อนไหว เก็บข้อมูลลับออกจากข้อความ log และกำหนดระยะเก็บ log ฝั่ง deploy
- ปิด LITEPHP_DEBUG ใน production เปิด PHP error logging และปิด display_errors กับ display_startup_errors ใน PHP-FPM
