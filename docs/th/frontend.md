# Frontend และ UI components

[English](../frontend.md)

LitePHP render HTML ด้วย PHP ในโหมดพร้อมใช้ ระบบเสิร์ฟ CSS ที่ build จาก Tailwind และ daisyUI, Alpine รุ่น CSP, HTMX, ไอคอน Lucide และฟอนต์ Inter กับ Noto Sans Thai จาก public/assets ดูเวอร์ชันและ SHA-256 ใน [รายการ assets](../../ASSETS.json) ส่วนไฟล์ใบอนุญาตรวมอยู่ใน ZIP สำหรับ production

## เรียกใช้ component

    <?= $view->ui('button', ['label' => 'บันทึก', 'variant' => 'primary', 'type' => 'submit']) ?>

เลือก layouts/app ด้วย $view->layout() และส่ง title, navigation ที่มีคู่ label/href และ current ที่เป็น path ปัจจุบัน ตั้ง language เป็น th สำหรับหน้าไทย ใส่ markup ที่เขียนโดยผู้พัฒนาใน page template หรือ section ส่วน props ของ component รับข้อมูลตามชนิดที่กำหนดและ escape ให้ก่อนแสดงผล

มี component สำหรับ sidebar, navigation, ปุ่ม, input, select, checkbox, ตาราง, pagination, modal, drawer, dropdown, toast, alert, badge, loading, empty และ error ดู [ตาราง props](../frontend.md#use-the-built-in-components) สำหรับรายละเอียด

ค่า variant ที่ใช้ร่วมกันคือ primary, neutral, info, success, warning และ error ใช้ path ของเว็บเดียวกันสำหรับลิงก์ ตั้ง ID ให้ไม่ซ้ำกันในหน้า และนำ token เดิมมาใช้สำหรับตัวอักษร ระยะห่าง และสีสถานะ ปุ่มสลับธีมใช้ค่าจากระบบและจำค่าที่ผู้ใช้เลือกเมื่อเบราว์เซอร์อนุญาต

## Gallery และ HTMX

เปิด gallery บนเครื่องพัฒนาด้วยคำสั่งต่อไปนี้ แล้วเข้า /ui

    LITEPHP_UI_GALLERY=1 LITEPHP_SECURE_COOKIES=0 php -S 127.0.0.1:8080 -t public public/index.php

Gallery ปิดตามค่าเริ่มต้น ให้คงสถานะปิดบนเว็บสาธารณะ ตัวอย่างรองรับฟอร์มปกติและ HTMX โดยส่งฟิลด์ CSRF เดียวกัน HTMX ส่งคำขอไปยัง origin เดียวกัน ปิด evaluated expressions และ response script tags และใช้ CSS ที่ bundle มาแสดงสถานะโหลด ให้ render fragment ผ่าน PHP template และใช้การตรวจสิทธิ์กับการ escape แบบเดียวกับหน้าเต็ม

## โหมดปรับแต่ง

หากต้องเพิ่ม utility หรือปรับ assets ใช้ Node และ npm เฉพาะเครื่องพัฒนา

    npm --prefix tools/frontend ci --ignore-scripts
    npm --prefix tools/frontend run build

ระบุ utility เป็นชื่อเต็มใน source หรือรายการ source ใน tools/frontend/input.css ใช้ design token เดิม ตรวจ diff ของ assets และ checksum ก่อนแพ็ก และขออนุมัติก่อนเปลี่ยนเวอร์ชัน dependencies

รัน browser tests เมื่อ PHP CLI 8.2+ อยู่ใน PATH

    cd tools/frontend
    npx --no-install playwright install chromium
    npm test

ตรวจภาพเปรียบเทียบก่อนอัปเดต baseline ด้วย npm test -- --update-snapshots และรัน php tests/run.php จากรากโปรเจกต์ ดูวิธีสร้าง ZIP ใน [คู่มือ deploy](deployment.md)
