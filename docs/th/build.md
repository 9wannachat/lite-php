# Build และสร้างแพ็กเกจ LitePHP

[English](../build.md)

เลือกคัดลอกโปรเจกต์พร้อม assets ที่ build มาแล้ว หรือสร้างโฟลเดอร์ production ที่ผ่านการตรวจได้จาก repo เดียว หากใช้โปรไฟล์ portable ภายในเว็บรูทเดิม ต้องตั้งกฎเว็บเซิร์ฟเวอร์ให้เรียบร้อยก่อน ดู [คู่มือ deploy](deployment.md)

## คำสั่ง build

    php lite assets:check
    php lite build --dry-run
    php lite build
    php lite build --profile=standard --output=dist/standard
    php lite build --zip --output=dist/packaged
    php lite release:verify dist/packaged
    php lite release:verify dist/packaged-release.zip
    php lite version
    php lite version:history

ค่าเริ่มต้นคือโฟลเดอร์ dist/litephp โปรไฟล์ portable ส่วน ZIP เสริมใช้ชื่อ dist/litephp-release.zip หากตั้งชื่อโฟลเดอร์เอง ZIP จะอยู่ข้างโฟลเดอร์ด้วยชื่อ DIRECTORY-release.zip ถ้า PHP ไม่มีส่วนขยาย Zip เครื่องมือยังสร้างโฟลเดอร์ได้ ส่วนการสร้างหรือตรวจ ZIP ใช้ส่วนขยายนี้เฉพาะฝั่งพัฒนา

เลือกปลายทางที่ยังไม่มีสำหรับ build แต่ละครั้ง ภายในโปรเจกต์ให้ใช้ path ใต้ dist ส่วน path นอกโปรเจกต์ต้องระบุชัดเจนและไม่มี symbolic link หรือส่วนย้อนกลับ เครื่องมือจะไม่ทับ output เดิม หากรัน verify โดยไม่ระบุ path จะใช้ปลายทางล่าสุดจากประวัติ build ในเครื่อง ระบบรองรับคำสั่งเดิม php tools/release/build.php [output.zip] สำหรับสร้าง ZIP โปรไฟล์ standard

Build รันชุดทดสอบ PHP ตรวจ checksum ของ assets และไฟล์ต้นทาง คัดลอกตาม allowlist ตรวจตัวบ่งชี้ข้อมูลลับ ตรวจ syntax และทดลองส่งคำขอไปยังแอปใน staging โดยแยกข้อมูลทดสอบชั่วคราว เครื่องพัฒนาต้องใช้ PHP 8.2 ขึ้นไปพร้อม proc_open และส่วนขยายสำหรับชุดทดสอบ ฝั่ง production ใช้เฉพาะ runtime ตามฟีเจอร์ของแอป ใช้ .liteignore ตัดไฟล์เพิ่มเติม โดยระบุ glob ที่อิงรากโปรเจกต์หนึ่งบรรทัดต่อรูปแบบ ลงท้ายด้วย / เพื่อเลือกทั้งโฟลเดอร์ ใช้ # สำหรับคอมเมนต์ ไฟล์ runtime ที่จำเป็น assets และ migration ตัดออกไม่ได้

## Assets

    php lite assets:build
    php lite assets:watch
    php lite build --assets --output=dist/custom-assets

Build ปกติตรวจ assets ที่อยู่ใน repo โดยไม่ใช้ Node หากต้อง build assets ใหม่ ให้ตรวจ lockfile แล้วรัน npm --prefix tools/frontend ci --ignore-scripts เองบนเครื่องพัฒนา คำสั่ง assets ไม่มีการติดตั้ง dependencies อัตโนมัติ ใช้ Ctrl-C เพื่อหยุด watcher เครื่องมือ Node ใช้ Tailwind และ daisyUI รุ่นที่ pin ไว้ พร้อมคัดลอกไลบรารีเบราว์เซอร์กับไฟล์ใบอนุญาตที่เกี่ยวข้อง

Asset manifest เก็บ checksum ของ PHP views, CSS, เครื่องมือ และ lockfile เมื่อ assets:check แจ้งว่าไฟล์ล้าสมัย ให้ rebuild บนเครื่องพัฒนา ใน production ชื่อ assets จะมี content hash และ URL ฟอนต์ใน CSS จะปรับตามชื่อใหม่ Build จะรวม assets ที่ตรวจสอบแล้วจาก directory output ก่อนหน้าไม่เกินสองชุดเมื่อหาไฟล์ได้ เก็บ assets รุ่นก่อนบนเซิร์ฟเวอร์ในช่วงเปลี่ยนผ่าน และวาง manifest เป็นไฟล์สุดท้าย ดู [การจัดการ releases](../releases.md)

## เวอร์ชัน

ใช้ --version=VERSION เพื่อกำหนดเวอร์ชันแอป หรือใช้ --bump=patch, --bump=minor หรือ --bump=major เพื่อเพิ่มจาก build ที่สำเร็จล่าสุด เมื่อค่า LITEPHP_APP_VERSION เปลี่ยนจะนับเป็นการตั้งเวอร์ชันแอปใหม่ตาม config หากไม่มีการเปลี่ยนค่า build จะใช้เวอร์ชันที่สำเร็จล่าสุด ส่วนเวอร์ชัน framework มาจาก config/release.php

ทุก build ที่สำเร็จได้ release ID และเวลา UTC ใหม่ ไฟล์เดิมที่ไม่เปลี่ยนจะมี checksum เท่าเดิม ส่วน manifest กับ ZIP สะท้อน ID ใหม่ ประวัติ build อยู่ใต้ dist และคำสั่ง version แสดงเวอร์ชันแพ็กเกจกับ release ที่ติดตั้งเมื่อมีบันทึก
