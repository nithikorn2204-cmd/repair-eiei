<?php
$role = 'tech'; require __DIR__.'/../../app/boot.php';
$me = me(); $steps = ['รับงานแล้ว','กำลังซ่อม','รออะไหล่','ซ่อมเสร็จ','ส่งคืนแล้ว'];
if ($me && p('do') === 'take') {
  $n = q("UPDATE jobs SET tech_id=?, status='รับงานแล้ว' WHERE id=? AND tech_id IS NULL", [$me['id'], p('id')])->rowCount();
  done($n ? 'รับงานแล้ว' : 'งานนี้มีช่างรับไปแล้ว');
}
if ($me && p('do') === 'update') {
  $price = p('price') === '' ? null : max(0, (int)p('price'));
  if (in_array(p('status'), $steps)) q("UPDATE jobs SET status=?, price=? WHERE id=? AND tech_id=?", [p('status'), $price, p('id'), $me['id']]);
  done('อัปเดตงานแล้ว');
}
if ($me && p('do') === 'profile') {
  q("UPDATE accounts SET phone=?, address=? WHERE id=?", [p('phone'), p('address'), $me['id']]); done('บันทึกที่อยู่แล้ว');
}
top('ระบบช่างซ่อม eiei', $me);
if (!$me) { login_form(); bottom(); exit; }
echo '<section><h2>งานรอรับ</h2><table>';
foreach (q("SELECT * FROM jobs WHERE tech_id IS NULL") as $j)
  echo '<tr><td>#'.$j['id'].' '.e($j['device']).' ('.e($j['service']).')<br>'.e($j['detail']).'</td><td><form method="post">'.csrf().'<input type="hidden" name="id" value="'.$j['id'].'"><button name="do" value="take">รับงาน</button></form></td></tr>';
echo '</table></section><section><h2>งานของฉัน</h2><div class="wide"><table>';
foreach (q("SELECT * FROM jobs WHERE tech_id=? ORDER BY id DESC", [$me['id']]) as $j) {
  echo '<tr><td>#'.$j['id'].' '.e($j['device']).'<br>'.e($j['detail']).'<br>'.e($j['phone']).'<br>'.e($j['address']).'<br>ชำระเงิน: '.e($j['pay_status']).'</td><td><form method="post">'.csrf().'<input type="hidden" name="id" value="'.$j['id'].'"><select name="status">';
  foreach ($steps as $s) echo '<option'.($s === $j['status'] ? ' selected' : '').'>'.$s.'</option>';
  echo '</select> <input type="number" name="price" min="0" placeholder="ค่าซ่อม (บาท)" value="'.e($j['price']).'"> <button name="do" value="update">บันทึก</button></form></td></tr>';
}
echo '</table></div></section><section><h2>ข้อมูลติดต่อและที่อยู่ของฉัน</h2><form class="stack" method="post">'.csrf().'<input name="phone" value="'.e($me['phone']).'" placeholder="เบอร์โทร"><textarea name="address" placeholder="ที่อยู่">'.e($me['address']).'</textarea><button name="do" value="profile">บันทึกที่อยู่</button></form></section>';
bottom();
