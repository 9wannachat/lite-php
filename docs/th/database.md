# ฐานข้อมูลและการตรวจข้อมูล

[English](../database.md) · [คู่มือภาษาไทย](../../README.th.md)

ตั้งการเชื่อมต่อเริ่มต้นใน config/database.php หรือส่งรายการการเชื่อมต่อ PDO แบบมีชื่อให้ Database

    use LitePHP\Database\Database;

    $db = new Database(['default' => ['sqlite::memory:']]);
    $db->query('CREATE TABLE notes (id INTEGER PRIMARY KEY, title TEXT NOT NULL)');
    $notes = $db->table('notes');
    $notes->insert(['id' => 1, 'title' => 'Hello']);
    $notes->where('id', 1)->update(['title' => 'Updated']);
    $item = $notes->where('id', 1)->first();
    $page = $notes->orderBy('id')->paginate(1, 20);
    $notes->where('id', 1)->delete();

SQL รองรับพารามิเตอร์ตามลำดับและแบบมีชื่อ กำหนด SQL และชื่อตารางหรือคอลัมน์ในโค้ดแอป แล้ว bind ค่าจากภายนอกแยกต่างหาก ตัวกรองของ query builder เชื่อมด้วย AND และคืน builder ตัวใหม่ คำสั่ง update และ delete ต้องมีตัวกรอง ผลแบ่งหน้ามี items, total, page และ size ควรกำหนดลำดับคงที่ด้วย orderBy เพื่อให้ผลแต่ละหน้าคาดการณ์ได้

ใช้ transaction() กับการเชื่อมต่อที่ระบุชื่อไว้ callback จะได้รับ PDO ของการเชื่อมต่อนั้น หากเกิด exception ระบบจะ rollback ส่วน transaction แบบซ้อนยังไม่รองรับ ใช้ Model เป็นคลาสพื้นฐานโดยกำหนด TABLE และกำหนด KEY เพิ่มได้เพื่อเรียก query() หรือ find() เก็บโค้ดเข้าถึงข้อมูลเฉพาะแอปไว้ใน repository

SQLite ใช้ PDO SQLite ส่วน MySQL และ MariaDB ใช้ PDO MySQL โดยควรระบุ utf8mb4 ใน DSN และ PostgreSQL ใช้ PDO PostgreSQL การตั้งค่าแต่ละการเชื่อมต่อเป็นอาร์เรย์ที่มี DSN ตามด้วยชื่อผู้ใช้และรหัสผ่านเมื่อจำเป็น

## การตรวจข้อมูล

    use LitePHP\Validation\Validator;

    $validator = new Validator($db, ['title.required' => 'กรุณาระบุชื่อเรื่อง']);
    $errors = $validator->validate(['title' => 'Hello'], [
        'title' => ['required', 'string', 'max:120'],
    ]);

ผลลัพธ์จัดตามชื่อฟิลด์ โดยแต่ละฟิลด์มีรายการ rule และ message กำหนดข้อความภาษาไทยได้ด้วยชื่อฟิลด์ประกอบชื่อกฎ หรือใช้ชื่อกฎอย่างเดียว กฎที่รองรับคือ required, nullable, string, integer, numeric, boolean, email, url, min, max, between, in, not_in, regex, confirmed, date, unique และ exists

ส่งอาร์กิวเมนต์ต่อท้ายกฎ เช่น between:1,8 หรือ unique:notes,title ส่วน confirmed จะตรวจเทียบกับฟิลด์ชื่อเดียวกันที่ต่อท้ายด้วย _confirmation สามารถใช้ closure ที่รับค่าฟิลด์และข้อมูลทั้งหมดสำหรับกฎเฉพาะแอป หากต้องรับประกันว่าข้อมูลไม่ซ้ำเมื่อมีหลายคำขอพร้อมกัน ให้กำหนด unique constraint ในฐานข้อมูลด้วย

## การทดสอบการเชื่อมต่อ

ชุดทดสอบใช้ SQLite โดยค่าเริ่มต้น สำหรับฐานข้อมูลอื่นให้ตั้ง LITEPHP_TEST_MYSQL_DSN, LITEPHP_TEST_MARIADB_DSN หรือ LITEPHP_TEST_PGSQL_DSN พร้อมตัวแปร _USER และ _PASSWORD ที่ตรงกัน แล้วรัน php tests/run.php ชุดทดสอบสร้างตารางชั่วคราวที่มองเห็นเฉพาะในการเชื่อมต่อที่ใช้ทดสอบ
