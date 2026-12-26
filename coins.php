<?php
/* coin economy: wallet, daily bonus, leaderboard, entry fee, prizes, purchase requests */
function mark_player(&$S, $id, $name, $av, $now) {
  $c = mark_cfg();
  if (!isset($S['players'][$id])) { $S['players'][$id] = array('name' => ($name !== '' ? $name : 'بازیکن'), 'av' => $av, 'coins' => (int)$c['start_coins'], 'next' => $now, 'created' => $now, 'games' => 0, 'wins' => 0, 'seen' => $now); }
  if ($name !== '') { $S['players'][$id]['name'] = $name; }
  if ($av !== '') { $S['players'][$id]['av'] = $av; }
  $S['players'][$id]['seen'] = $now;
}
function mark_me($S, $id, $now) { $p = $S['players'][$id]; return array('coins' => (int)$p['coins'], 'next' => (int)$p['next'], 'now' => $now, 'games' => (int)$p['games'], 'wins' => (int)$p['wins']); }
function mark_coins(&$S, $in, $id, $name, $av, $now) {
  $c = mark_cfg(); $act = (string)$in['act'];
  mark_player($S, $id, $name, $av, $now); $P = &$S['players'][$id];
  if ($act === 'me') { return array_merge(array('ok' => 1), mark_me($S, $id, $now)); }
  if ($act === 'daily') {
    if ($now >= $P['next']) { $P['coins'] += (int)$c['daily']; $P['next'] = $now + 86400; return array_merge(array('ok' => 1, 'got' => (int)$c['daily']), mark_me($S, $id, $now)); }
    return array_merge(array('ok' => 1, 'got' => 0), mark_me($S, $id, $now));
  }
  if ($act === 'board') {
    $l = array(); foreach ($S['players'] as $uid => $p) { $l[] = array('id' => (string)$uid, 'name' => $p['name'], 'av' => $p['av'], 'coins' => (int)$p['coins'], 'wins' => (int)$p['wins']); }
    usort($l, function ($a, $b) { return $b['coins'] - $a['coins']; });
    $rank = 0; foreach ($l as $i => $r) { if ($r['id'] === (string)$id) { $rank = $i + 1; } }
    return array('ok' => 1, 'rank' => $rank, 'total' => count($l), 'list' => array_slice($l, 0, 100), 'me' => $id);
  }
  if ($act === 'shop') {
    $mine = array(); foreach (array_reverse($S['purchases']) as $q) { if ($q['uid'] === $id && count($mine) < 8) { $mine[] = array('coins' => $q['coins'], 'toman' => $q['toman'], 'ref' => $q['ref'], 'st' => $q['st'], 't' => $q['t']); } }
    return array('ok' => 1, 'card' => $c['card'], 'phone' => $c['phone'], 'owner' => $c['owner'], 'price1000' => (int)$c['price1000'], 'mine' => $mine);
  }
  if ($act === 'buy') {
    $n = (int)(isset($in['coins']) ? $in['coins'] : 0); $ref = mark_str(isset($in['ref']) ? $in['ref'] : '', 40);
    if ($n < 1000 || $n > 50000 || $n % 1000 !== 0 || $ref === '') { return array('ok' => 0, 'err' => 'bad'); }
    $pend = 0; foreach ($S['purchases'] as $q) { if ($q['uid'] === $id && $q['st'] === 'pending') { $pend++; } }
    if ($pend >= 3) { return array('ok' => 0, 'err' => 'many'); }
    $S['pseq']++; $S['purchases'][] = array('id' => $S['pseq'], 'uid' => $id, 'name' => $P['name'], 'coins' => $n, 'toman' => (int)($n / 1000 * $c['price1000']), 'ref' => $ref, 't' => $now, 'st' => 'pending');
    return array('ok' => 1);
  }
  if ($act === 'start') { /* entry fee: solo game, or a room game started by its host */
    $mode = isset($in['mode']) ? $in['mode'] : 'solo'; $ids = array($id);
    if ($mode === 'room') {
      $rid = isset($S['users'][$id]['room']) ? $S['users'][$id]['room'] : null;
      if (!$rid || !isset($S['rooms'][$rid]) || $S['rooms'][$rid]['host'] !== $id) { return array('ok' => 0, 'err' => 'room'); }
      $ids = array($id); $want = isset($in['players']) && is_array($in['players']) ? $in['players'] : array();
      foreach ($want as $w) { $w = (string)$w; if ($w !== $id && in_array($w, $S['rooms'][$rid]['members']) && !in_array($w, $ids)) { $ids[] = $w; } }
    }
    $low = array(); foreach ($ids as $u) { if (!isset($S['players'][$u])) { $nm = isset($S['users'][$u]['name']) ? $S['users'][$u]['name'] : ''; mark_player($S, $u, $nm, isset($S['users'][$u]['av']) ? $S['users'][$u]['av'] : '', $now); } if ($S['players'][$u]['coins'] < $c['fee']) { $low[] = $S['players'][$u]['name']; } }
    if ($low) { return array('ok' => 0, 'err' => 'low', 'who' => $low, 'coins' => (int)$P['coins']); }
    foreach ($ids as $u) { $S['players'][$u]['coins'] -= (int)$c['fee']; $S['players'][$u]['games']++; }
    $mid = bin2hex(random_bytes(6)); $S['matches'][$mid] = array('host' => $id, 'players' => $ids, 't' => $now, 'done' => false);
    foreach ($S['matches'] as $k => $m) { if ($now - $m['t'] > 86400) { unset($S['matches'][$k]); } }
    return array('ok' => 1, 'mid' => $mid, 'coins' => (int)$P['coins'], 'fee' => (int)$c['fee']);
  }
  if ($act === 'finish') { /* prizes for the winners of a finished game, reported by the host */
    $mid = isset($in['mid']) ? (string)$in['mid'] : ''; $m = isset($S['matches'][$mid]) ? $S['matches'][$mid] : null;
    if (!$m || $m['host'] !== $id || $m['done']) { return array('ok' => 0, 'err' => 'match', 'coins' => (int)$P['coins']); }
    if ($now - $m['t'] < (int)$c['min_match_sec']) { $S['matches'][$mid]['done'] = true; return array('ok' => 0, 'err' => 'short', 'coins' => (int)$P['coins']); }
    $S['matches'][$mid]['done'] = true; $win = isset($in['winners']) && is_array($in['winners']) ? $in['winners'] : array(); $paid = array();
    foreach ($win as $w) { $w = (string)$w; if (in_array($w, $m['players']) && isset($S['players'][$w]) && !in_array($w, $paid)) { $S['players'][$w]['coins'] += (int)$c['win']; $S['players'][$w]['wins']++; $paid[] = $w; } }
    return array('ok' => 1, 'win' => (int)$c['win'], 'paid' => count($paid), 'coins' => (int)$P['coins']);
  }
  return array('ok' => 0, 'err' => 'act');
}
