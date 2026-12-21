<?php
$role = 'user'; require __DIR__.'/../app/boot.php';
$me = me();
if (p('do') === 'register') { new_account('user'); done('สมัครสมาชิกแล้ว เข้าสู่ระบบได้เลย'); }
if ($me && p('do') === 'repair') {
  if (!q("SELECT 1 FROM services WHERE name=?", [p('service')])->fetch() || !p('device') || !p('detail') || !p('phone') || !p('address')) done('กรุณากรอกข้อมูลให้ครบ');
  q("INSERT INTO jobs(user_id,service,device,detail,phone,address,created) VALUES(?,?,?,?,?,?,?)",
    [$me['id'], p('service'), p('device'), p('detail'), p('phone'), p('address'), date('d/m/Y H:i')]);
  done('ส่งแจ้งซ่อมแล้ว');
}
if ($me && p('do') === 'pay') {
  $m = p('method'); $ref = p('ref');
  if (!in_array($m, ['cod','bank']) || ($m === 'bank' && $ref === '')) done('โอนผ่านธนาคารต้องใส่เลขอ้างอิงการโอน');
  q("UPDATE jobs SET pay_method=?, pay_ref=?, pay_status=? WHERE id=? AND user_id=? AND price IS NOT NULL AND pay_status!='ชำระแล้ว'",
    [$m === 'cod' ? 'เก็บปลายทาง' : 'โอนธนาคาร', $ref, $m === 'cod' ? 'เก็บปลายทาง' : 'รอตรวจสอบ', p('id'), $me['id']]);
  done('บันทึกวิธีชำระเงินแล้ว');
}
top('eiei ซ่อมคอม', $me);
echo '<section><h2>ค่าบริการ</h2><table>';
foreach (q("SELECT * FROM services") as $s) echo '<tr><td>'.e($s['name']).'</td><td>เริ่มต้น '.e($s['price']).' บาท</td></tr>';
echo '</table></section>';
if (!$me) {
  login_form();
  echo '<section><h2>สมัครสมาชิก</h2><form class="stack" method="post">'.csrf().'<input name="name" placeholder="ชื่อ-นามสกุล" required><input name="phone" placeholder="เบอร์โทร" required><input name="username" placeholder="ชื่อผู้ใช้" required><input type="password" name="password" placeholder="รหัสผ่าน (6 ตัวขึ้นไป)" required><button name="do" value="register">สมัครสมาชิก</button></form></section>';
} else {
  echo '<section><h2>แจ้งซ่อมคอมพิวเตอร์</h2><form class="stack" method="post">'.csrf().'<select name="service">';
  foreach (q("SELECT * FROM services") as $s) echo '<option>'.e($s['name']).'</option>';
  echo '</select><input name="device" placeholder="เครื่อง/รุ่น" required><textarea name="detail" placeholder="อาการเสีย" required></textarea><input name="phone" value="'.e($me['phone']).'" placeholder="เบอร์โทร" required><textarea name="address" placeholder="ที่อยู่" required></textarea><button name="do" value="repair">ส่งแจ้งซ่อม</button></form></section>';
  echo '<section><h2>ติดตามสถานะและชำระเงิน</h2><p>บัญชีสำหรับโอน: ธนาคาร ______ เลขที่ ______ ชื่อบัญชี ______</p><div class="wide"><table><tr><th>งาน</th><th>สถานะ</th><th>ค่าซ่อม</th><th>ชำระเงิน</th></tr>';
  foreach (q("SELECT j.*, t.name tech, t.phone tphone, t.address taddr FROM jobs j LEFT JOIN accounts t ON t.id=j.tech_id WHERE user_id=? ORDER BY j.id DESC", [$me['id']]) as $j) {
    echo '<tr><td>#'.$j['id'].' '.e($j['device']).'<br>'.e($j['service']).'</td><td>'.e($j['status']);
    if ($j['tech']) echo '<br>ผู้ดูแลงาน '.e($j['tech']).' '.e($j['tphone']).'<br>'.e($j['taddr']);
    echo '</td><td>'.($j['price'] === null ? 'รอประเมินราคา' : e($j['price']).' บาท').'</td><td>'.e($j['pay_status']);
    if ($j['price'] !== null && $j['pay_status'] !== 'ชำระแล้ว')
      echo '<form method="post">'.csrf().'<input type="hidden" name="id" value="'.$j['id'].'"><select name="method"><option value="cod">เก็บปลายทาง</option><option value="bank">โอนธนาคาร</option></select><input name="ref" placeholder="เลขอ้างอิงการโอน"><button name="do" value="pay">ยืนยัน</button></form>';
    echo '</td></tr>';
  }
  echo '</table></div></section>';
}
bottom();
