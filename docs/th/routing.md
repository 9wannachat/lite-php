# Routing และ HTTP

[English](../routing.md) · [คู่มือภาษาไทย](../../README.th.md)

ประกาศ route ใน routes/web.php โดยใช้ callable หรือคู่ชื่อคลาส controller กับชื่อเมธอด Controller ที่สร้างผ่าน container ใช้ constructor injection ได้

    use LitePHP\Http\Request;
    use LitePHP\Http\Response;
    use LitePHP\Router\Router;

    $router->group('/api', [], static function (Router $router): void {
        $router->add('GET', '/items/{id}/{slug?}', static function (Request $request): Response {
            return Response::json($request->params);
        }, 'item', constraints: ['id' => '[0-9]+']);
    });

    $url = $router->url('item', ['id' => 42]);

Router รองรับ GET, POST, PUT, PATCH, DELETE, OPTIONS และ HEAD พารามิเตอร์ที่เว้นได้ต้องอยู่ท้าย route และกำหนดค่าตามลำดับ เงื่อนไขใช้ส่วนของนิพจน์ PCRE ที่กำหนดจากโค้ด เมื่อสร้าง URL ระบบจะตรวจและเข้ารหัสแต่ละส่วน เลือก route ที่ตรงตามลำดับประกาศ และเลือก HEAD ที่ประกาศไว้ก่อนใช้ GET เป็นทางสำรอง หาก path ตรงแต่เมธอดไม่ตรงจะคืน 405 พร้อม Allow ส่วน OPTIONS จะตอบอัตโนมัติสำหรับ path ที่รู้จัก และ path ที่ไม่ตรงจะคืน 404

Request มี query, ข้อมูลฟอร์ม, metadata ของไฟล์อัปโหลด, cookie, header, URI และพารามิเตอร์ของ route ใช้ json() อ่าน JSON และจัดการ JsonException เมื่อข้อมูลผิดรูปแบบ PHP อ่านข้อมูลฟอร์มมาตรฐานจาก POST สำหรับเมธอดอื่นให้อ่าน raw body หรือ JSON เมื่ออยู่หลัง reverse proxy ให้ส่ง IP ของ proxy ที่เชื่อถือได้เข้า clientIp()

สร้าง response ด้วย Response::html(), json(), redirect(), stream() หรือ download() โดย download() รับ path ที่เซิร์ฟเวอร์เลือก หาก path แบบสัมพัทธ์มาจากผู้ใช้ ให้ตรวจผ่าน Security\Path ก่อน withHeader() และ withCookie() คืน response ตัวใหม่ Cookie มีค่าเริ่มต้น Secure, HttpOnly และ SameSite=Lax ให้ controller คืน response เพื่อให้แอปจัดการการส่งข้อมูล สำหรับ streaming ให้ส่ง writer callback ผ่าน response

ลงทะเบียน global middleware ด้วย Application::middleware() และส่ง middleware ของ route หรือกลุ่มเป็นชื่อคลาสหรือ instance ของ LitePHP\Middleware\Middleware ระบบเรียกจาก global ไปยังกลุ่มชั้นนอก กลุ่มชั้นใน และ route ตามลำดับ แต่ละ middleware จะคืน response ทันทีหรือเรียก handler ถัดไปก็ได้ Exception จะไปยังตัวจัดการข้อผิดพลาดของแอป ใช้ Application::onTerminate() ลงทะเบียน callback ที่ทำงานหลังการส่ง response
