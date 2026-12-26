<?php
/* shared helpers: settings (config.php) and the one state file with locking */
function mark_cfg() {
  static $c = null; if ($c !== null) { return $c; }
  $d = array('card' => '', 'phone' => '', 'owner' => '', 'price1000' => 20000, 'admin_pass' => 'CHANGE_ME_NOW', 'start_coins' => 500, 'fee' => 100, 'win' => 250, 'daily' => 50, 'min_match_sec' => 120);
  $f = __DIR__ . '/config.php'; $u = file_exists($f) ? include $f : array();
  $c = is_array($u) ? array_merge($d, $u) : $d;
  if (getenv('MARK_ADMIN_PASS')) { $c['admin_pass'] = getenv('MARK_ADMIN_PASS'); }
  if (getenv('MARK_MIN_MATCH') !== false && getenv('MARK_MIN_MATCH') !== '') { $c['min_match_sec'] = (int)getenv('MARK_MIN_MATCH'); }
  return $c;
}
function mark_dir() {
  $dir = __DIR__ . '/data'; if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
  if (!file_exists($dir . '/.htaccess')) { @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n"); }
  if (!file_exists($dir . '/index.html')) { @file_put_contents($dir . '/index.html', ''); }
  return $dir;
}
/* the state is stored inside a .php file whose first line is "<?php exit; ?>", so it can never be downloaded */
function mark_open() {
  $fp = fopen(mark_dir() . '/state.php', 'c+'); if (!$fp) { return array(null, array()); }
  flock($fp, LOCK_EX); $txt = stream_get_contents($fp); $j = strpos($txt, "\n");
  $S = ($txt !== '' && $j !== false) ? json_decode(substr($txt, $j + 1), true) : null; if (!is_array($S)) { $S = array(); }
  foreach (array('users', 'rooms', 'inbox', 'seq', 'inv', 'players', 'matches', 'purchases') as $k) { if (!isset($S[$k]) || !is_array($S[$k])) { $S[$k] = array(); } }
  if (!isset($S['pseq'])) { $S['pseq'] = 0; }
  return array($fp, $S);
}
function mark_save($fp, $S) { ftruncate($fp, 0); rewind($fp); fwrite($fp, "<?php exit; ?>\n" . json_encode($S, JSON_UNESCAPED_UNICODE)); fflush($fp); flock($fp, LOCK_UN); fclose($fp); }
function mark_str($v, $n) { $v = (string)$v; if (preg_match('/^.{0,' . (int)$n . '}/us', $v, $m)) { return $m[0]; } return substr($v, 0, $n); }
