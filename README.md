# eiei ระบบรับซ่อมคอมพิวเตอร์ (PHP + SQLite)

## รันในเครื่อง (PHP 8 ขึ้นไป เปิด pdo_sqlite)
    php -S localhost:8000 -t public
- ลูกค้า: http://localhost:8000/
- ช่าง: http://localhost:8000/tech/   (บัญชีช่างสร้างโดยแอดมิน)
- แอดมิน: http://localhost:8000/admin/

ฐานข้อมูล `data/eiei.db` สร้างเองเมื่อเปิดครั้งแรก
เข้าแอดมินครั้งแรกแล้วเปลี่ยนรหัสทันที
เมื่อขึ้นโฮสต์จริง ให้ตั้ง document root เป็นโฟลเดอร์ public และใช้ HTTPS
