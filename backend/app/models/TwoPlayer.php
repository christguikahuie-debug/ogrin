<?php
// Jeux à deux (exactement 2 joueurs, au tour par tour) : Puissance 4, Pendu, Plus ou moins, Mémoire, Bataille navale, Dames.
// Toutes les règles sont vérifiées ici, côté serveur. Les informations secrètes (mot, nombre, cartes, bateaux) ne sont jamais envoyées au navigateur adverse.
final class TwoPlayer {
 const TYPES = ['connect4', 'hangman', 'guess', 'memory', 'battleship', 'checkers', 'quiz'];
 const FACES = ['🐘', '🦍', '🐒', '🦧', '🐆', '🐅', '🐗', '🦌', '🐻', '🦊', '🐺', '🦔']; // 12 paires pour la mémoire
 const QUIZ = [
  ['Quelle est la capitale politique de la Côte d’Ivoire ?', ['Abidjan', 'Yamoussoukro', 'Bouaké', 'San-Pédro'], 1],
  ['Quelle est la capitale économique de la Côte d’Ivoire ?', ['Abidjan', 'Bouaké', 'Daloa', 'Korhogo'], 0],
  ['En quelle année la Côte d’Ivoire est-elle devenue indépendante ?', ['1958', '1960', '1962', '1965'], 1],
  ['Quelle est la monnaie utilisée en Côte d’Ivoire ?', ['Le cédi', 'Le franc CFA', 'Le naira', 'Le dirham'], 1],
  ['Quel plat ivoirien est fait de bananes plantains frites ?', ['L’alloco', 'Le kédjenou', 'L’attiéké', 'La sauce graine'], 0],
  ['Dans quoi cuit traditionnellement le kédjenou ?', ['Un canari (pot en terre)', 'Un four à pain', 'Une friteuse', 'Un barbecue'], 0],
  ['Quel est le surnom de l’équipe nationale de football de Côte d’Ivoire ?', ['Les Lions', 'Les Éléphants', 'Les Aigles', 'Les Panthères'], 1],
  ['Dans quel club anglais Didier Drogba a-t-il connu ses plus grands succès ?', ['Arsenal', 'Chelsea', 'Liverpool', 'Manchester United'], 1],
  ['En quelle année la Côte d’Ivoire a-t-elle remporté sa première Coupe d’Afrique des nations ?', ['1992', '1998', '2006', '2015'], 0],
  ['Quelle lagune borde la ville d’Abidjan ?', ['La lagune Ébrié', 'Le lac Tchad', 'Le lac Tanganyika', 'Le lac Victoria'], 0],
  ['Lequel de ces pays n’a pas de frontière avec la Côte d’Ivoire ?', ['Le Ghana', 'La Guinée', 'Le Sénégal', 'Le Liberia'], 2],
  ['Quel océan borde la Côte d’Ivoire ?', ['L’océan Indien', 'L’océan Atlantique', 'L’océan Pacifique', 'L’océan Arctique'], 1],
  ['La Côte d’Ivoire est le premier producteur mondial de…', ['Café', 'Cacao', 'Thé', 'Coton'], 1],
  ['Dans quelle ville se trouve la basilique Notre-Dame de la Paix ?', ['Abidjan', 'Bouaké', 'Yamoussoukro', 'Man'], 2],
  ['Quel genre musical ivoirien est né sur les campus universitaires ?', ['Le zouglou', 'Le mbalax', 'Le highlife', 'Le makossa'], 0],
  ['Quel style de musique et de danse a été lancé par Douk Saga ?', ['Le coupé-décalé', 'La rumba', 'L’afrobeat', 'Le soukous'], 0],
  ['Quel artiste ivoirien est célèbre pour son reggae ?', ['Alpha Blondy', 'Fally Ipupa', 'Youssou N’Dour', 'Salif Keita'], 0],
  ['Quel est le plus grand pays d’Afrique par sa superficie ?', ['L’Algérie', 'La RD Congo', 'Le Soudan', 'La Libye'], 0],
  ['Quel est le plus long fleuve d’Afrique ?', ['Le Congo', 'Le Niger', 'Le Nil', 'Le Zambèze'], 2],
  ['Quelle est la capitale du Ghana ?', ['Accra', 'Lagos', 'Kumasi', 'Lomé'], 0],
  ['Quelle est la capitale du Nigeria ?', ['Lagos', 'Abuja', 'Kano', 'Ibadan'], 1],
  ['Quelle est la capitale du Sénégal ?', ['Dakar', 'Saint-Louis', 'Thiès', 'Touba'], 0],
  ['Quelle est la plus haute montagne d’Afrique ?', ['Le mont Kenya', 'Le Kilimandjaro', 'Le mont Cameroun', 'Le Toubkal'], 1],
  ['Quel est le plus grand désert chaud du monde ?', ['Le Kalahari', 'Le Sahara', 'Le Gobi', 'Le Namib'], 1],
  ['Combien de joueurs une équipe de football aligne-t-elle sur le terrain ?', ['9', '10', '11', '12'], 2],
  ['Quelle planète est la plus proche du Soleil ?', ['Vénus', 'Mercure', 'Mars', 'La Terre'], 1],
  ['Combien font 7 × 8 ?', ['54', '56', '58', '64'], 1],
  ['Quel est le plus grand animal terrestre ?', ['La girafe', 'L’éléphant d’Afrique', 'Le rhinocéros', 'L’hippopotame'], 1],
  ['Quel est le plus grand océan du monde ?', ['L’Atlantique', 'L’océan Indien', 'Le Pacifique', 'L’Arctique'], 2],
  ['Quelle est la capitale du Mali ?', ['Bamako', 'Gao', 'Tombouctou', 'Ségou'], 0],
  ['Quel pays a remporté la Coupe du monde de football en 2022 ?', ['La France', 'L’Argentine', 'Le Brésil', 'La Croatie'], 1],
  ['Quelle est la formule chimique de l’eau ?', ['H2O', 'CO2', 'O2', 'NaCl'], 0],
 ];

 static function init(string $type, array $p): array {
  $p = array_map('intval', array_values($p));
  $base = ['players' => $p, 'turn' => 0, 'winner' => null];
  return $base + match ($type) {
   'connect4' => ['board' => array_fill(0, 42, 0), 'last' => null],
   'hangman' => ['phase' => 'set', 'word' => '', 'guessed' => [], 'errors' => 0, 'max' => 7],
   'guess' => ['secret' => random_int(1, 100), 'history' => []],
   'memory' => ['deck' => self::deck(), 'matched' => array_fill(0, 24, false), 'open' => [], 'scores' => array_fill_keys($p, 0)],
   'battleship' => ['ships' => [$p[0] => self::fleet(), $p[1] => self::fleet()], 'shots' => [$p[0] => [], $p[1] => []]],
   'checkers' => ['board' => self::startBoard(), 'chain' => null, 'last' => null],
   'quiz' => ['ids' => self::quizIds(), 'idx' => 0, 'total' => 12, 'scores' => array_fill_keys($p, 0), 'locked' => [], 'last' => null],
  };
 }
 private static function quizIds(): array { $k = array_keys(self::QUIZ); shuffle($k); return array_slice($k, 0, 12); }
 private static function deck(): array { $d = array_merge(self::FACES, self::FACES); shuffle($d); return $d; }
 private static function startBoard(): array {
  $b = array_fill(0, 64, 0);
  for ($r = 0; $r < 8; $r++) for ($c = 0; $c < 8; $c++) if (($r + $c) % 2 === 1) { if ($r < 3) $b[$r * 8 + $c] = 3; elseif ($r > 4) $b[$r * 8 + $c] = 1; }
  return $b;
 }
 // Flotte placée au hasard sur une grille 8x8 : un bateau de 4 cases, deux de 3, un de 2.
 private static function fleet(): array {
  $taken = []; $fleet = [];
  foreach ([4, 3, 3, 2] as $len) {
   for (;;) {
    $h = random_int(0, 1) === 1; $r = random_int(0, $h ? 7 : 8 - $len); $c = random_int(0, $h ? 8 - $len : 7); $cells = [];
    for ($k = 0; $k < $len; $k++) $cells[] = ($r + ($h ? 0 : $k)) * 8 + $c + ($h ? $k : 0);
    if (!array_intersect($cells, $taken)) { $taken = array_merge($taken, $cells); $fleet[] = $cells; break; }
   }
  }
  return $fleet;
 }
 private static function plain(string $s): string {
  return strtr(mb_strtolower($s), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c']);
 }

 // ---------- Ce que voit un joueur ----------
 static function view(string $type, array $s, int $uid, bool $fin): array {
  switch ($type) {
   case 'hangman':
    $word = (string)$s['word']; $setter = $uid === $s['players'][0];
    $s['shown'] = array_map(fn($ch) => in_array($ch, $s['guessed'], true) ? $ch : null, $word === '' ? [] : str_split($word));
    if (!$setter && !$fin) unset($s['word']);
    break;
   case 'guess':
    if (!$fin) unset($s['secret']);
    break;
   case 'memory':
    $s['cards'] = array_map(fn($i) => ($s['matched'][$i] || in_array($i, $s['open'], true)) ? $s['deck'][$i] : null, range(0, 23));
    unset($s['deck']);
    break;
   case 'battleship':
    $opp = $s['players'][0] === $uid ? $s['players'][1] : $s['players'][0];
    $incoming = $s['shots'][$opp] ?? []; $my = $s['shots'][$uid] ?? []; $sunk = []; $left = 0; $myLeft = 0;
    foreach ($s['ships'][$opp] as $ship) {
     if (count(array_filter($ship, fn($c) => ($my[$c] ?? 0) === 1)) === count($ship)) $sunk = array_merge($sunk, $ship); else $left++;
    }
    foreach ($s['ships'][$uid] as $ship) if (count(array_filter($ship, fn($c) => ($incoming[$c] ?? 0) === 1)) < count($ship)) $myLeft++;
    $out = ['players' => $s['players'], 'turn' => $s['turn'], 'winner' => $s['winner'], 'mine' => array_merge(...$s['ships'][$uid]),
     'incoming' => (object)$incoming, 'shots' => (object)$my, 'sunk' => $sunk, 'oppLeft' => $left, 'myLeft' => $myLeft];
    if ($fin) $out['oppShips'] = array_merge(...$s['ships'][$opp]);
    return $out;
   case 'quiz': // la bonne réponse n'est jamais envoyée avant la fin de la question
    $id = $s['ids'][$s['idx']] ?? null;
    if ($id !== null && !$fin) { $s['question'] = self::QUIZ[$id][0]; $s['options'] = self::QUIZ[$id][1]; }
    unset($s['ids']);
    break;
   case 'checkers':
    if (!$fin && $s['players'][$s['turn']] === $uid)
     $s['legal'] = array_map(fn($mv) => [$mv['from'], $mv['to']], self::legal($s['board'], $s['turn'], $s['chain']));
    break;
  }
  return $s;
 }

 // ---------- Un coup ----------
 static function move(string $type, array &$s, int $uid, array $m, bool &$done): ?string {
  if (!in_array($uid, $s['players'], true)) return 'Tu ne joues pas dans cette partie';
  if ($type !== 'quiz' && (int)$s['players'][$s['turn']] !== $uid) return 'Ce n’est pas ton tour'; // le quiz se joue en même temps
  return match ($type) {
   'connect4' => self::connect4($s, $uid, $m, $done), 'hangman' => self::hangman($s, $uid, $m, $done),
   'guess' => self::guess($s, $uid, $m, $done), 'memory' => self::memory($s, $uid, $m, $done),
   'battleship' => self::battleship($s, $uid, $m, $done), 'checkers' => self::checkers($s, $uid, $m, $done),
   'quiz' => self::quiz($s, $uid, $m, $done),
  };
 }

 // --- Quiz duel : 12 questions à 4 choix. Le premier qui répond juste marque le point ; une mauvaise réponse te bloque pour la question.
 private static function quiz(array &$s, int $uid, array $m, bool &$done): ?string {
  $c = (int)($m['choice'] ?? -1);
  if ($c < 0 || $c > 3) return 'Choix invalide';
  if (in_array($uid, $s['locked'], true)) return 'Tu as déjà répondu à cette question';
  [$q, $opts, $ok] = self::QUIZ[$s['ids'][$s['idx']]];
  if ($c === $ok) { $s['scores'][$uid]++; $s['last'] = ['a' => $opts[$ok], 'winner' => $uid]; self::quizNext($s, $done); }
  else {
   $s['locked'][] = $uid;
   if (count($s['locked']) >= 2) { $s['last'] = ['a' => $opts[$ok], 'winner' => null]; self::quizNext($s, $done); } // personne n'a trouvé
  }
  return null;
 }
 private static function quizNext(array &$s, bool &$done): void {
  $s['idx']++; $s['locked'] = [];
  if ($s['idx'] >= count($s['ids'])) {
   $x = $s['scores'][$s['players'][0]]; $y = $s['scores'][$s['players'][1]];
   $s['winner'] = $x === $y ? 0 : ($x > $y ? $s['players'][0] : $s['players'][1]); $done = true;
  }
 }

 // --- Puissance 4 : grille 6 lignes x 7 colonnes, 4 jetons alignés
 private static function connect4(array &$s, int $uid, array $m, bool &$done): ?string {
  $col = (int)($m['col'] ?? -1);
  if ($col < 0 || $col > 6) return 'Colonne invalide';
  $v = $s['turn'] + 1;
  for ($r = 5; $r >= 0; $r--) if ($s['board'][$r * 7 + $col] === 0) break;
  if ($r < 0) return 'Colonne pleine';
  $s['board'][$r * 7 + $col] = $v; $s['last'] = [$r, $col];
  if (self::four($s['board'], $r, $col, $v)) { $s['winner'] = $uid; $done = true; }
  elseif (!in_array(0, $s['board'], true)) { $s['winner'] = 0; $done = true; } // 0 = égalité
  else $s['turn'] = 1 - $s['turn'];
  return null;
 }
 private static function four(array $b, int $r, int $c, int $v): bool {
  foreach ([[0, 1], [1, 0], [1, 1], [1, -1]] as [$dr, $dc]) {
   $n = 1;
   foreach ([1, -1] as $sg) {
    $rr = $r + $sg * $dr; $cc = $c + $sg * $dc;
    while ($rr >= 0 && $rr < 6 && $cc >= 0 && $cc < 7 && $b[$rr * 7 + $cc] === $v) { $n++; $rr += $sg * $dr; $cc += $sg * $dc; }
   }
   if ($n >= 4) return true;
  }
  return false;
 }

 // --- Pendu à deux : le joueur 1 choisit le mot, le joueur 2 devine (7 erreurs maximum). Les rôles s'inversent à chaque revanche.
 private static function hangman(array &$s, int $uid, array $m, bool &$done): ?string {
  if ($s['phase'] === 'set') {
   $w = strtoupper(self::plain(trim((string)($m['word'] ?? ''))));
   if (!preg_match('/^[A-Z]{3,15}$/', $w)) return 'Mot invalide : 3 à 15 lettres, sans espace';
   $s['word'] = $w; $s['phase'] = 'guess'; $s['turn'] = 1;
   return null;
  }
  $l = strtoupper(self::plain(trim((string)($m['letter'] ?? ''))));
  if (!preg_match('/^[A-Z]$/', $l)) return 'Lettre invalide';
  if (in_array($l, $s['guessed'], true)) return 'Lettre déjà jouée';
  $s['guessed'][] = $l;
  if (!str_contains($s['word'], $l)) $s['errors']++;
  $all = true; foreach (str_split($s['word']) as $ch) if (!in_array($ch, $s['guessed'], true)) $all = false;
  if ($all) { $s['winner'] = $uid; $done = true; }
  elseif ($s['errors'] >= $s['max']) { $s['winner'] = $s['players'][0]; $done = true; }
  return null;
 }

 // --- Plus ou moins : nombre secret tiré au sort (1 à 100), les joueurs devinent chacun leur tour ; le premier à le trouver gagne
 private static function guess(array &$s, int $uid, array $m, bool &$done): ?string {
  $n = (int)($m['n'] ?? 0);
  if ($n < 1 || $n > 100) return 'Choisis un nombre entre 1 et 100';
  $hint = $n < $s['secret'] ? 'plus' : ($n > $s['secret'] ? 'moins' : 'trouve');
  $s['history'][] = ['uid' => $uid, 'n' => $n, 'hint' => $hint]; $s['history'] = array_slice($s['history'], -12);
  if ($hint === 'trouve') { $s['winner'] = $uid; $done = true; } else $s['turn'] = 1 - $s['turn'];
  return null;
 }

 // --- Mémoire : 12 paires. Une paire trouvée = on rejoue. Une erreur = les cartes restent visibles jusqu'au prochain coup de l'adversaire.
 private static function memory(array &$s, int $uid, array $m, bool &$done): ?string {
  $i = (int)($m['i'] ?? -1);
  if ($i < 0 || $i > 23) return 'Carte invalide';
  if (count($s['open']) >= 2) $s['open'] = [];
  if ($s['matched'][$i] || in_array($i, $s['open'], true)) return 'Carte déjà retournée';
  $s['open'][] = $i;
  if (count($s['open']) === 2) {
   [$a, $b] = $s['open'];
   if ($s['deck'][$a] === $s['deck'][$b]) { $s['matched'][$a] = $s['matched'][$b] = true; $s['scores'][$uid]++; $s['open'] = []; }
   else $s['turn'] = 1 - $s['turn'];
  }
  if (!in_array(false, $s['matched'], true)) {
   $x = $s['scores'][$s['players'][0]]; $y = $s['scores'][$s['players'][1]];
   $s['winner'] = $x === $y ? 0 : ($x > $y ? $s['players'][0] : $s['players'][1]); $done = true;
  }
  return null;
 }

 // --- Bataille navale : grille 8x8, flottes placées au hasard, touché = on rejoue
 private static function battleship(array &$s, int $uid, array $m, bool &$done): ?string {
  $cell = (int)($m['cell'] ?? -1);
  if ($cell < 0 || $cell > 63) return 'Case invalide';
  $opp = $s['players'][0] === $uid ? $s['players'][1] : $s['players'][0];
  if (isset($s['shots'][$uid][$cell])) return 'Tu as déjà tiré ici';
  $hit = false; foreach ($s['ships'][$opp] as $ship) if (in_array($cell, $ship, true)) $hit = true;
  $s['shots'][$uid][$cell] = $hit ? 1 : 0;
  $all = true; foreach ($s['ships'][$opp] as $ship) foreach ($ship as $c) if (($s['shots'][$uid][$c] ?? 0) !== 1) $all = false;
  if ($all) { $s['winner'] = $uid; $done = true; }
  elseif (!$hit) $s['turn'] = 1 - $s['turn'];
  return null;
 }

 // --- Dames 8x8 : pions avancent en diagonale, prise obligatoire (en chaîne), promotion en dame sur la dernière rangée.
 // Valeurs : 1 pion joueur 1, 2 dame joueur 1, 3 pion joueur 2, 4 dame joueur 2. Le joueur 1 joue en bas et monte.
 private static function side(int $v): int { return $v <= 2 ? 0 : 1; }
 private static function cmoves(array $b, int $i, bool $capOnly): array {
  $v = $b[$i]; if ($v === 0) return [];
  $side = self::side($v); $r = intdiv($i, 8); $c = $i % 8; $out = [];
  $dirs = ($v === 2 || $v === 4) ? [[-1, -1], [-1, 1], [1, -1], [1, 1]] : ($side === 0 ? [[-1, -1], [-1, 1]] : [[1, -1], [1, 1]]);
  foreach ($dirs as [$dr, $dc]) {
   $r1 = $r + $dr; $c1 = $c + $dc;
   if ($r1 < 0 || $r1 > 7 || $c1 < 0 || $c1 > 7) continue;
   $t = $b[$r1 * 8 + $c1];
   if ($t === 0) { if (!$capOnly) $out[] = ['from' => $i, 'to' => $r1 * 8 + $c1, 'cap' => null]; }
   elseif (self::side($t) !== $side) {
    $r2 = $r + 2 * $dr; $c2 = $c + 2 * $dc;
    if ($r2 >= 0 && $r2 <= 7 && $c2 >= 0 && $c2 <= 7 && $b[$r2 * 8 + $c2] === 0) $out[] = ['from' => $i, 'to' => $r2 * 8 + $c2, 'cap' => $r1 * 8 + $c1];
   }
  }
  return $out;
 }
 private static function legal(array $b, int $side, ?int $chain): array {
  $caps = []; $simple = [];
  for ($i = 0; $i < 64; $i++) {
   if ($b[$i] === 0 || self::side($b[$i]) !== $side) continue;
   if ($chain !== null && $i !== $chain) continue;
   foreach (self::cmoves($b, $i, false) as $mv) { if ($mv['cap'] !== null) $caps[] = $mv; else $simple[] = $mv; }
  }
  return $caps ?: ($chain !== null ? [] : $simple); // prise obligatoire
 }
 private static function checkers(array &$s, int $uid, array $m, bool &$done): ?string {
  $from = (int)($m['from'] ?? -1); $to = (int)($m['to'] ?? -1); $found = null;
  foreach (self::legal($s['board'], $s['turn'], $s['chain']) as $mv) if ($mv['from'] === $from && $mv['to'] === $to) { $found = $mv; break; }
  if (!$found) return 'Coup interdit (la prise est obligatoire)';
  $v = $s['board'][$from]; $s['board'][$to] = $v; $s['board'][$from] = 0;
  if ($found['cap'] !== null) $s['board'][$found['cap']] = 0;
  $promoted = false; $row = intdiv($to, 8);
  if ($v === 1 && $row === 0) { $s['board'][$to] = 2; $promoted = true; } elseif ($v === 3 && $row === 7) { $s['board'][$to] = 4; $promoted = true; }
  $s['last'] = ['from' => $from, 'to' => $to];
  if ($found['cap'] !== null && !$promoted && self::cmoves($s['board'], $to, true)) { $s['chain'] = $to; } // il doit continuer à prendre
  else {
   $s['chain'] = null; $s['turn'] = 1 - $s['turn'];
   if (!self::legal($s['board'], $s['turn'], null)) { $s['winner'] = $uid; $done = true; } // l'adversaire ne peut plus jouer
  }
  return null;
 }
}
