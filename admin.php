<?php
/* MARK admin: approve coin purchases, see and correct players. Password is in config.php */
session_start(); require_once __DIR__ . '/lib.php'; $c = mark_cfg();
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
function h($t) { return htmlspecialchars((string)$t, ENT_QUOTES, 'UTF-8'); }
if ($c['admin_pass'] === '' || $c['admin_pass'] === 'CHANGE_ME_NOW') { echo '<meta charset="utf-8"><body dir="rtl" style="font-family:tahoma;padding:20px">ابتدا در فایل config.php مقدار admin_pass را عوض کن و دوباره این صفحه را باز کن.</body>'; exit; }
if (isset($_POST['pass'])) { if (hash_equals((string)$c['admin_pass'], (string)$_POST['pass'])) { $_SESSION['ok'] = 1; $_SESSION['tok'] = bin2hex(random_bytes(8)); } else { $err = 'رمز اشتباه است'; } header('Location: admin.php'); if (isset($err)) { $_SESSION['err'] = $err; } exit; }
if (isset($_GET['out'])) { session_destroy(); header('Location: admin.php'); exit; }
if (empty($_SESSION['ok'])) { echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body dir="rtl" style="font-family:tahoma;padding:20px"><h3>ورود مدیر مارک</h3>' . (isset($_SESSION['err']) ? '<p style="color:red">' . h($_SESSION['err']) . '</p>' : '') . '<form method="post"><input type="password" name="pass" placeholder="رمز"> <button>ورود</button></form></body>'; unset($_SESSION['err']); exit; }
list($fp, $S) = mark_open(); $dirty = false; $msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tok']) && hash_equals($_SESSION['tok'], (string)$_POST['tok'])) {
  if (isset($_POST['approve']) || isset($_POST['reject'])) {
    $pid = (int)(isset($_POST['approve']) ? $_POST['approve'] : $_POST['reject']);
    foreach ($S['purchases'] as $k => $q) { if ($q['id'] === $pid && $q['st'] === 'pending') {
      if (isset($_POST['approve'])) { if (isset($S['players'][$q['uid']])) { $S['players'][$q['uid']]['coins'] += (int)$q['coins']; $S['purchases'][$k]['st'] = 'done'; $msg = 'تایید شد و سکه اضافه شد'; } }
      else { $S['purchases'][$k]['st'] = 'rejected'; $msg = 'رد شد'; } $dirty = true; } }
  } elseif (isset($_POST['adj']) && isset($S['players'][(string)$_POST['uid']])) {
    $S['players'][(string)$_POST['uid']]['coins'] = max(0, (int)$S['players'][(string)$_POST['uid']]['coins'] + (int)$_POST['delta']); $dirty = true; $msg = 'سکه‌ی بازیکن اصلاح شد';
  }
}
if ($dirty) { mark_save($fp, $S); } else { flock($fp, LOCK_UN); fclose($fp); }
$tok = h($_SESSION['tok']);
echo '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body dir="rtl" style="font-family:tahoma;padding:14px;max-width:900px;margin:auto"><h2>مدیریت مارک</h2><a href="admin.php?out=1">خروج</a>' . ($msg ? '<p style="color:green">' . h($msg) . '</p>' : '');
echo '<h3>درخواست‌های خرید سکه (در انتظار)</h3><table border="1" cellpadding="6" style="border-collapse:collapse;width:100%"><tr><th>بازیکن</th><th>سکه</th><th>مبلغ (تومان)</th><th>۴ رقم آخر کارت / پیگیری</th><th>زمان</th><th></th></tr>'; $n = 0;
foreach ($S['purchases'] as $q) { if ($q['st'] !== 'pending') { continue; } $n++;
  echo '<tr><td>' . h($q['name']) . '</td><td>' . (int)$q['coins'] . '</td><td>' . number_format((int)$q['toman']) . '</td><td>' . h($q['ref']) . '</td><td>' . date('Y-m-d H:i', $q['t']) . '</td><td><form method="post" style="margin:0"><input type="hidden" name="tok" value="' . $tok . '"><button name="approve" value="' . (int)$q['id'] . '">تایید و افزودن سکه</button> <button name="reject" value="' . (int)$q['id'] . '">رد</button></form></td></tr>'; }
if (!$n) { echo '<tr><td colspan="6">درخواستی نیست</td></tr>'; } echo '</table>';
echo '<h3>بازیکن‌ها (بیشترین سکه اول)</h3><table border="1" cellpadding="6" style="border-collapse:collapse;width:100%"><tr><th>#</th><th>اسم</th><th>سکه</th><th>بازی</th><th>برد</th><th>تغییر سکه</th></tr>';
$pl = $S['players']; uasort($pl, function ($a, $b) { return $b['coins'] - $a['coins']; }); $i = 0;
foreach (array_slice($pl, 0, 300, true) as $uid => $p) { $i++;
  echo '<tr><td>' . $i . '</td><td>' . h($p['av'] . ' ' . $p['name']) . '</td><td>' . (int)$p['coins'] . '</td><td>' . (int)$p['games'] . '</td><td>' . (int)$p['wins'] . '</td><td><form method="post" style="margin:0"><input type="hidden" name="tok" value="' . $tok . '"><input type="hidden" name="uid" value="' . h($uid) . '"><input name="delta" size="6" placeholder="+۱۰۰ یا -۱۰۰"> <button name="adj" value="1">اعمال</button></form></td></tr>'; }
echo '</table></body>';
