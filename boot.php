<?php
// ใช้ร่วมกันทั้ง 3 เว็บ ($role = user | tech | admin)
ini_set('session.use_strict_mode', '1');
session_name("eiei_$role");
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
date_default_timezone_set('Asia/Bangkok');

$db = new PDO('sqlite:' . __DIR__ . '/../data/eiei.db', null, null, [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec("
CREATE TABLE IF NOT EXISTS accounts(id INTEGER PRIMARY KEY, role TEXT, username TEXT UNIQUE, pass TEXT, name TEXT, phone TEXT, address TEXT);
CREATE TABLE IF NOT EXISTS services(id INTEGER PRIMARY KEY, name TEXT UNIQUE, price INTEGER);
CREATE TABLE IF NOT EXISTS jobs(id INTEGER PRIMARY KEY, user_id INTEGER, tech_id INTEGER, service TEXT, device TEXT, detail TEXT, phone TEXT, address TEXT,
  status TEXT DEFAULT 'รอรับงาน', price INTEGER, pay_method TEXT, pay_ref TEXT, pay_status TEXT DEFAULT 'ยังไม่ชำระ', created TEXT);
CREATE TABLE IF NOT EXISTS logs(id INTEGER PRIMARY KEY, at INTEGER, ip TEXT, who TEXT, event TEXT);
");
if (!q("SELECT 1 FROM accounts WHERE role='admin'")->fetch()) {
  q("INSERT INTO accounts(role,username,pass,name) VALUES('admin','eiei',?,'ผู้ดูแลระบบ')", [password_hash('00168aa', PASSWORD_DEFAULT)]);
  foreach (['ตรวจเช็กอาการ'=>100, 'ลง Windows / โปรแกรม'=>300, 'ล้างเครื่อง เปลี่ยนซิลิโคน'=>350, 'กำจัดไวรัส'=>300, 'เปลี่ยนอุปกรณ์ (ไม่รวมอะไหล่)'=>200, 'กู้ข้อมูล'=>800] as $n=>$p)
    q("INSERT INTO services(name,price) VALUES(?,?)", [$n, $p]);
}

function q($sql, $args = []) { global $db; $s = $db->prepare($sql); $s->execute($args); return $s; }
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function p($k) { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function csrf() { $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">'; }
function logit($who, $event) { q("INSERT INTO logs(at,ip,who,event) VALUES(?,?,?,?)", [time(), $_SERVER['REMOTE_ADDR'] ?? '', $who, $event]); }
function done($msg) { $_SESSION['msg'] = $msg; header('Location: ' . $_SERVER['PHP_SELF']); exit; }
function me() {
  global $role;
  return q("SELECT * FROM accounts WHERE id=? AND role=?", [$_SESSION['uid'] ?? 0, $role])->fetch();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($_SESSION['csrf'] ?? '', p('csrf'))) { http_response_code(403); exit('คำขอไม่ถูกต้อง กรุณาโหลดหน้าใหม่'); }
  if (p('do') === 'login') {
    $u = p('username'); $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $fails = q("SELECT COUNT(*) c FROM logs WHERE ip=? AND who=? AND event='login_fail' AND at>?", [$ip, $u, time()-600])->fetch()['c'];
    if ($fails >= 5) done('ใส่รหัสผิดหลายครั้ง กรุณารอ 10 นาที');
    $a = q("SELECT * FROM accounts WHERE username=? AND role=?", [$u, $role])->fetch();
    if ($a && password_verify(p('password'), $a['pass'])) {
      session_regenerate_id(true); $_SESSION['uid'] = $a['id']; logit($u, 'login_ok'); done('เข้าสู่ระบบแล้ว');
    }
    logit($u, 'login_fail'); done('ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
  }
  if (p('do') === 'logout') { session_destroy(); header('Location: ' . $_SERVER['PHP_SELF']); exit; }
}

function new_account($role) {
  if (!preg_match('/^\w{3,30}$/', p('username')) || strlen(p('password')) < 6 || p('name') === '') done('ชื่อผู้ใช้ 3-30 ตัว (อังกฤษ/ตัวเลข) รหัสอย่างน้อย 6 ตัว และต้องใส่ชื่อ');
  if (q("SELECT 1 FROM accounts WHERE username=?", [p('username')])->fetch()) done('ชื่อผู้ใช้นี้มีแล้ว');
  q("INSERT INTO accounts(role,username,pass,name,phone) VALUES(?,?,?,?,?)", [$role, p('username'), password_hash(p('password'), PASSWORD_DEFAULT), p('name'), p('phone')]);
}

function top($title, $account) {
  $msg = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']);
  echo '<!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).'</title><style>
  body{margin:0;background:#0e1b2a;color:#e8f1f8;font:16px/1.6 "Sarabun",Tahoma,sans-serif}
  header{display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:1rem 5%;background:#122b3f;border-bottom:4px double #e2a93b}
  h1{margin:0;font-size:1.4rem}main{max-width:960px;margin:auto;padding:1rem}
  section{border-left:3px solid #35c4b5;padding:.2rem 1rem 1rem;margin:1.5rem 0;background:#142436}
  input,select,textarea,button{font:inherit;padding:.45rem;margin:.25rem 0;border-radius:3px;border:1px solid #5b7a94;background:#fff;color:#111;max-width:100%}
  form.stack{display:grid;max-width:420px}button{background:#35c4b5;border:0;cursor:pointer;font-weight:bold}
  .wide{overflow-x:auto}table{border-collapse:collapse;width:100%}td,th{border-bottom:1px solid #35506a;padding:.4rem;text-align:left;vertical-align:top}
  .msg{background:#e2a93b;color:#111;padding:.6rem 1rem}
  </style></head><body><header><h1>🖥️ '.e($title).'</h1>';
  if ($account) echo '<form method="post">'.csrf().e($account['name']).' <button name="do" value="logout">ออกจากระบบ</button></form>';
  echo '</header><main>';
  if ($msg) echo '<p class="msg">'.e($msg).'</p>';
}
function bottom() { echo '</main></body></html>'; }
function login_form() {
  echo '<section><h2>เข้าสู่ระบบ</h2><form class="stack" method="post">'.csrf().'<input name="username" placeholder="ชื่อผู้ใช้" required><input type="password" name="password" placeholder="รหัสผ่าน" required><button name="do" value="login">เข้าสู่ระบบ</button></form></section>';
}
