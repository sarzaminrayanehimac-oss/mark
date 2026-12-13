<?php
/* MARK online lobby for ordinary PHP hosting - nothing to run, just upload (version 1.0.4).
   The game talks to this file by short HTTP requests (polling). State is kept in data/state-*.json. */
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
if (isset($_GET['ping'])) { echo json_encode(array('ok' => 1, 'v' => '1.0.4')); exit; }
$PRESENT = (int)(getenv('MARK_PRESENT') ?: 10);   /* seconds without a request before a player counts as away */
$GRACE = (int)(getenv('MARK_GRACE') ?: 60);        /* seconds a player may be away from a running game before an AI replaces him */
$dir = __DIR__ . '/data'; if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
if (!file_exists($dir . '/.htaccess')) { @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n"); }
if (!file_exists($dir . '/index.html')) { @file_put_contents($dir . '/index.html', ''); }
$file = $dir . '/state-' . substr(md5(__DIR__ . php_uname()), 0, 12) . '.json';
$raw = file_get_contents('php://input'); if (strlen($raw) > 300000) { http_response_code(413); echo '{"ok":0}'; exit; }
$in = json_decode($raw, true);
if (!is_array($in) || empty($in['id'])) { echo '{"ok":0}'; exit; }
$id = substr(preg_replace('/[^A-Za-z0-9]/', '', (string)$in['id']), 0, 40); if ($id === '') { echo '{"ok":0}'; exit; }
$now = time();
$fp = fopen($file, 'c+'); if (!$fp) { echo '{"ok":0}'; exit; }
flock($fp, LOCK_EX); $txt = stream_get_contents($fp); $S = $txt ? json_decode($txt, true) : null; if (!is_array($S)) { $S = array(); }
foreach (array('users', 'rooms', 'inbox', 'seq', 'inv') as $k) { if (!isset($S[$k]) || !is_array($S[$k])) { $S[$k] = array(); } }

function present($u) { global $now, $PRESENT; return ($now - $u['seen']) <= $PRESENT; }
function push($to, $m) {
  global $S; if (!isset($S['users'][$to])) { return; }
  $n = (isset($S['seq'][$to]) ? $S['seq'][$to] : 0) + 1; $S['seq'][$to] = $n;
  if (!isset($S['inbox'][$to])) { $S['inbox'][$to] = array(); }
  if ($m['t'] === 'msg' && isset($m['d']['t']) && $m['d']['t'] === 'view') { /* only the newest view matters */
    $S['inbox'][$to] = array_values(array_filter($S['inbox'][$to], function ($x) use ($m) { return !($x['m']['t'] === 'msg' && isset($x['m']['d']['t']) && $x['m']['d']['t'] === 'view' && $x['m']['from'] === $m['from']); }));
  }
  $S['inbox'][$to][] = array('n' => $n, 'm' => $m);
  if (count($S['inbox'][$to]) > 300) { array_shift($S['inbox'][$to]); }
}
function roomInfo($r) {
  global $S; $mem = array();
  foreach ($r['members'] as $i) { $m = isset($r['meta'][$i]) ? $r['meta'][$i] : array(); $u = isset($S['users'][$i]) ? $S['users'][$i] : null;
    $mem[] = array('id' => $i, 'name' => isset($m['name']) ? $m['name'] : '?', 'av' => isset($m['av']) ? $m['av'] : '', 'away' => $u ? !present($u) : true); }
  return array('id' => $r['id'], 'host' => $r['host'], 'started' => $r['started'], 'members' => $mem);
}
function dropRoom($rid) { global $S; if (!isset($S['rooms'][$rid])) { return; } foreach ($S['rooms'][$rid]['members'] as $i) { if (isset($S['users'][$i])) { $S['users'][$i]['room'] = null; } } unset($S['rooms'][$rid]); }
function removeMember($rid, $uid) {
  global $S; if (!isset($S['rooms'][$rid])) { return; } $r = &$S['rooms'][$rid];
  $r['members'] = array_values(array_filter($r['members'], function ($i) use ($uid) { return $i !== $uid; })); unset($r['meta'][$uid]);
  if (isset($S['users'][$uid])) { $S['users'][$uid]['room'] = null; }
  if ($r['started'] && count($r['members']) <= 1) { unset($r); dropRoom($rid); }
}
function leaveRoom($uid) {
  global $S; $rid = isset($S['users'][$uid]['room']) ? $S['users'][$uid]['room'] : null; if (!$rid || !isset($S['rooms'][$rid])) { return; }
  if ($S['rooms'][$rid]['host'] === $uid) { dropRoom($rid); } else { removeMember($rid, $uid); }
}
function gc() {
  global $S, $now, $GRACE;
  foreach (array_keys($S['rooms']) as $rid) {
    if (!isset($S['rooms'][$rid])) { continue; } $r = $S['rooms'][$rid];
    $h = isset($S['users'][$r['host']]) ? $S['users'][$r['host']] : null;
    if (!$h || ($now - $h['seen']) > 20) { dropRoom($rid); continue; }
    foreach ($r['members'] as $i) { if ($i === $r['host']) { continue; }
      $u = isset($S['users'][$i]) ? $S['users'][$i] : null; $gone = $u ? ($now - $u['seen']) : 9999;
      if ($gone > ($r['started'] ? $GRACE : 15)) { removeMember($rid, $i); if (!isset($S['rooms'][$rid])) { break; } } }
  }
  foreach (array_keys($S['users']) as $u) { if (($now - $S['users'][$u]['seen']) > 600) { unset($S['users'][$u], $S['inbox'][$u], $S['seq'][$u]); } }
}
function str($v, $n) { $v = (string)$v; if (preg_match('/^.{0,' . (int)$n . '}/us', $v, $m)) { return $m[0]; } return substr($v, 0, $n); }

/* ---- who is calling ---- */
$name = str(isset($in['name']) ? $in['name'] : '', 16); if ($name === '') { $name = 'بازیکن'; } $av = str(isset($in['av']) ? $in['av'] : '', 8);
if (!isset($S['users'][$id])) { $S['users'][$id] = array('name' => $name, 'av' => $av, 'seen' => $now, 'room' => null); }
$S['users'][$id]['name'] = $name; $S['users'][$id]['av'] = $av; $S['users'][$id]['seen'] = $now;
$rid0 = $S['users'][$id]['room']; if ($rid0 && isset($S['rooms'][$rid0])) { $S['rooms'][$rid0]['meta'][$id] = array('name' => $name, 'av' => $av); }
gc();

/* ---- messages from this player ---- */
$msgs = (isset($in['msgs']) && is_array($in['msgs'])) ? array_slice($in['msgs'], 0, 30) : array();
foreach ($msgs as $m) {
  if (!is_array($m) || !isset($m['t'])) { continue; } $t = $m['t'];
  $me = &$S['users'][$id]; $myRid = $me['room']; $mr = ($myRid && isset($S['rooms'][$myRid])) ? $S['rooms'][$myRid] : null;
  if ($t === 'invite') {
    $to = isset($m['to']) ? (string)$m['to'] : ''; $tu = isset($S['users'][$to]) ? $S['users'][$to] : null;
    $trid = $tu ? $tu['room'] : null; $tr = ($trid && isset($S['rooms'][$trid])) ? $S['rooms'][$trid] : null;
    if (!$tu || $to === $id || !present($tu) || ($tr && $tr['started']) || ($mr && ($mr['host'] !== $id || $mr['started']))) { push($id, array('t' => 'busy', 'to' => $to)); }
    elseif ($mr && count($mr['members']) >= 4) { push($id, array('t' => 'full')); }
    else { $S['inv'][$id . '>' . $to] = $now; push($to, array('t' => 'invited', 'from' => array('id' => $id, 'name' => $me['name'], 'av' => $me['av']))); }
  } elseif ($t === 'reply') {
    $h = isset($m['to']) ? (string)$m['to'] : ''; $k = $h . '>' . $id;
    if (!isset($S['users'][$h]) || !isset($S['inv'][$k])) { unset($me); continue; } unset($S['inv'][$k]);
    if (empty($m['ok'])) { push($h, array('t' => 'declined', 'from' => $me['name'])); unset($me); continue; }
    $hrid = $S['users'][$h]['room'];
    if (!$hrid || !isset($S['rooms'][$hrid])) {
      $hrid = bin2hex(random_bytes(4));
      $S['rooms'][$hrid] = array('id' => $hrid, 'host' => $h, 'members' => array($h), 'started' => false, 'meta' => array($h => array('name' => $S['users'][$h]['name'], 'av' => $S['users'][$h]['av'])));
      $S['users'][$h]['room'] = $hrid;
    }
    if ($S['rooms'][$hrid]['started'] || count($S['rooms'][$hrid]['members']) >= 4) { push($id, array('t' => 'full')); unset($me); continue; }
    if ($me['room'] && $me['room'] !== $hrid) { leaveRoom($id); }
    if (!in_array($id, $S['rooms'][$hrid]['members'])) { $S['rooms'][$hrid]['members'][] = $id; $me['room'] = $hrid; }
    $S['rooms'][$hrid]['meta'][$id] = array('name' => $me['name'], 'av' => $me['av']);
  } elseif ($t === 'start' || $t === 'stop') {
    if ($mr && $mr['host'] === $id) { $S['rooms'][$myRid]['started'] = ($t === 'start'); }
  } elseif ($t === 'leave') { leaveRoom($id);
  } elseif ($t === 'fwd' || $t === 'bc') {
    if ($mr) {
      $targets = ($t === 'bc') ? array_values(array_filter($mr['members'], function ($i) use ($id) { return $i !== $id; })) : ((isset($m['to']) && in_array($m['to'], $mr['members'])) ? array($m['to']) : array());
      foreach ($targets as $to) { push($to, array('t' => 'msg', 'from' => $id, 'd' => isset($m['d']) ? $m['d'] : null)); }
    }
  }
  unset($me);
}

/* ---- answer: what is new for this player ---- */
$cur = isset($in['cur']) ? (int)$in['cur'] : 0; $seq = isset($S['seq'][$id]) ? $S['seq'][$id] : 0; if ($cur > $seq) { $cur = 0; }
$items = isset($S['inbox'][$id]) ? $S['inbox'][$id] : array(); $out = array(); $max = $cur;
foreach ($items as $it) { if ($it['n'] > $cur) { $out[] = $it['m']; if ($it['n'] > $max) { $max = $it['n']; } } }
$S['inbox'][$id] = array_values(array_filter($items, function ($it) use ($max) { return $it['n'] > $max; }));
$users = array(); foreach ($S['users'] as $uid => $u) { if (($now - $u['seen']) <= 15) { $users[] = array('id' => (string)$uid, 'name' => $u['name'], 'av' => $u['av'], 'room' => !empty($u['room'])); } }
$rid = $S['users'][$id]['room']; $room = ($rid && isset($S['rooms'][$rid])) ? roomInfo($S['rooms'][$rid]) : null;
ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($S, JSON_UNESCAPED_UNICODE)); fflush($fp); flock($fp, LOCK_UN); fclose($fp);
echo json_encode(array('ok' => 1, 'cur' => $max, 'msgs' => $out, 'users' => $users, 'room' => $room), JSON_UNESCAPED_UNICODE);
