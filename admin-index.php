<?php
$role = 'admin'; require __DIR__.'/../../app/boot.php';
$me = me();
if ($me && p('do') === 'addtech') { new_account('tech'); logit($me['username'], 'add_tech '.p('username')); done('เพิ่มช่างแล้ว'); }
if ($me && p('do') === 'price') { q("UPDATE services SET price=? WHERE id=?", [max(0,(int)p('price')), p('id')]); done('แก้ราคาแล้ว'); }
if ($me && p('do') === 'paid') { q("UPDATE jobs SET pay_status='ชำระแล้ว' WHERE id=?", [p('id')]); logit($me['username'], 'paid #'.p('id')); done('ยืนยันการชำระแล้ว'); }
if ($me && p('do') === 'delete') { q("DELETE FROM accounts WHERE id=? AND role!='admin'", [p('id')]); logit($me['username'], 'delete_account '.p('id')); done('ลบบัญชีแล้ว'); }
if ($me && p('do') === 'passwd') {
  if (strlen(p('password')) < 8) done('รหัสใหม่ต้องมีอย่างน้อย 8 ตัว');
  q("UPDATE accounts SET pass=? WHERE id=?", [password_hash(p('password'), PASSWORD_DEFAULT), $me['id']]); logit($me['username'], 'change_password'); done('เปลี่ยนรหัสแล้ว');
}
top('หลังบ้านแอดมิน eiei', $me);
if (!$me) { login_form(); bottom(); exit; }
function btn($do, $id, $label) { return '<form method="post" onsubmit="this.querySelector(\'button\').disabled=true">'.csrf().'<input type="hidden" name="id" value="'.(int)$id.'"><input type="hidden" name="do" value="'.$do.'"><button>'.$label.'</button></form>'; }
echo '<section><h2>งานซ่อมทั้งหมด</h2><div class="wide"><table><tr><th>งาน</th><th>ลูกค้า / ช่าง</th><th>สถานะ</th><th>การเงิน</th></tr>';
foreach (q("SELECT j.*, u.name uname, t.name tname FROM jobs j LEFT JOIN accounts u ON u.id=j.user_id LEFT JOIN accounts t ON t.id=j.tech_id ORDER BY j.id DESC") as $j) {
  echo '<tr><td>#'.$j['id'].' '.e($j['device']).'<br>'.e($j['service']).'<br>'.e($j['created']).'</td><td>'.e($j['uname']).' '.e($j['phone']).'<br>'.e($j['address']).'<br>ช่าง: '.e($j['tname']).'</td><td>'.e($j['status']).'</td><td>'.e($j['price']).' '.e($j['pay_method']).' '.e($j['pay_ref']).'<br>'.e($j['pay_status']);
  if ($j['price'] !== null && $j['pay_status'] !== 'ชำระแล้ว') echo btn('paid', $j['id'], 'ยืนยันว่าชำระแล้ว');
  echo '</td></tr>';
}
echo '</table></div></section><section><h2>บัญชีผู้ใช้</h2><table>';
foreach (q("SELECT * FROM accounts WHERE role!='admin'") as $a) echo '<tr><td>'.e($a['role']).'</td><td>'.e($a['username']).' '.e($a['name']).'<br>'.e($a['phone']).' '.e($a['address']).'</td><td>'.btn('delete', $a['id'], 'ลบ').'</td></tr>';
echo '</table></section><section><h2>เพิ่มช่างซ่อม</h2><form class="stack" method="post">'.csrf().'<input name="name" placeholder="ชื่อช่าง" required><input name="phone" placeholder="เบอร์โทร"><input name="username" placeholder="ชื่อผู้ใช้" required><input type="password" name="password" placeholder="รหัสผ่าน" required><button name="do" value="addtech">เพิ่มช่าง</button></form></section><section><h2>ค่าบริการ</h2>';
foreach (q("SELECT * FROM services") as $s) echo '<form method="post">'.csrf().e($s['name']).' <input type="hidden" name="id" value="'.$s['id'].'"><input type="number" name="price" min="0" value="'.$s['price'].'"> <button name="do" value="price">บันทึกราคา</button></form>';
echo '</section><section><h2>ความปลอดภัย</h2><form method="post">'.csrf().'<input type="password" name="password" placeholder="รหัสแอดมินใหม่"> <button name="do" value="passwd">เปลี่ยนรหัส</button></form><div class="wide"><table><tr><th>เวลา</th><th>IP</th><th>ผู้ใช้</th><th>เหตุการณ์</th></tr>';
foreach (q("SELECT * FROM logs ORDER BY id DESC LIMIT 50") as $l) echo '<tr><td>'.date('d/m H:i', $l['at']).'</td><td>'.e($l['ip']).'</td><td>'.e($l['who']).'</td><td>'.e($l['event']).'</td></tr>';
echo '</table></div></section>';
bottom();
