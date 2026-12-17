<?php
// Logique des jeux. L'état est stocké en JSON dans la table games ; chaque coup est appliqué
// dans une transaction (SELECT ... FOR UPDATE) : les deux joueurs voient toujours le même état.
final class Game {
 const TYPES = ['truth_dare', 'pass_match', 'riddle', 'rps', 'connect4', 'hangman', 'guess', 'memory', 'battleship', 'checkers', 'quiz'];
 const ROUNDS = 12; // nombre de manches / questions par partie
 const AC = ['Fais 10 pompes et décris-les', 'Parle comme un chef de maquis pendant 1 minute', 'Imite ton animal préféré', 'Envoie un sticker qui décrit ton humeur'];
 const VE = ['Quel est ton plus gros fou rire ?', 'Ta pire honte devant la classe ?', 'Le dernier petit mensonge que tu as dit ?', 'Ton plat préféré de maman ?'];
 const PM = ['Attiéké avec pizza', 'Se lever à 5h tous les matins', 'Voyager seul(e)', 'Chanter en public', 'Un maquis sans musique', 'Une série toute la nuit', 'Dormir à la belle étoile', 'Cuisiner pour 20 personnes', 'Danser le zouglou', 'Un plat très pimenté', 'Marcher sous la pluie', 'Un week-end sans téléphone', 'Apprendre une nouvelle langue', 'Un match de foot au stade', 'Garba tous les jours', 'Une baignade à Assinie', 'Une soirée calme à la maison', 'Parler devant 100 personnes', 'Un film d’horreur', 'Un voyage surprise', 'Le chocolat noir', 'Une balade en forêt', 'Faire du sport à l’aube', 'Cuisiner avec des amis'];
 const RIDDLES = [
  ['Plus je sèche, plus je mouille. Que suis-je ?', 'serviette'],
  ['Je suis plein de trous mais je retiens l’eau. Que suis-je ?', 'eponge'],
  ['Plus tu en prends, plus tu en laisses derrière toi. Que suis-je ?', 'pas'],
  ['Qu’est-ce qui monte et descend sans bouger ?', 'escalier'],
  ['J’ai des dents mais je ne mords pas. Que suis-je ?', 'peigne'],
  ['Je vole sans ailes et je pleure sans yeux. Que suis-je ?', 'nuage'],
  ['J’ai des touches mais je n’ouvre aucune porte. Que suis-je ?', 'piano|clavier'],
  ['J’ai un cou mais pas de tête. Que suis-je ?', 'bouteille'],
  ['J’ai des aiguilles mais je ne pique pas. Que suis-je ?', 'horloge|montre|pendule|reveil'],
  ['Plus il y en a, moins on voit. Que suis-je ?', 'obscurite|noir|nuit'],
  ['Je suis toujours devant toi mais tu ne peux jamais me voir. Que suis-je ?', 'futur|avenir'],
  ['Qu’est-ce qui t’appartient mais que les autres utilisent plus que toi ?', 'prenom|nom'],
  ['J’ai une bouche mais je ne mange pas, un lit mais je ne dors pas. Que suis-je ?', 'riviere|fleuve'],
  ['Qu’est-ce qui se brise dès qu’on le prononce ?', 'silence'],
  ['Je grandis quand on me nourrit et je meurs quand on me donne à boire. Que suis-je ?', 'feu'],
  ['Le matin à quatre pattes, le midi à deux, le soir à trois. Qui est-ce ?', 'homme|humain|etre humain'],
  ['J’ai un œil mais je ne vois pas. Que suis-je ?', 'aiguille'],
  ['Plus on me lave, plus je deviens sale. Que suis-je ?', 'tableau|ardoise'],
  ['Noir quand tu m’achètes, rouge quand tu m’utilises, gris quand tu me jettes. Que suis-je ?', 'charbon|braise'],
  ['Qu’est-ce qui tombe sans jamais se relever ?', 'pluie|nuit'],
  ['J’ai des villes sans maisons, des forêts sans arbres et de l’eau sans poissons. Que suis-je ?', 'carte'],
  ['J’ai des feuilles mais je ne suis pas un arbre. Que suis-je ?', 'livre|cahier'],
  ['Je brille la nuit, je change de forme chaque mois et je ne suis pas une lampe. Que suis-je ?', 'lune'],
  ['Plus léger qu’une plume, pourtant même le plus fort ne peut me retenir longtemps. Que suis-je ?', 'souffle|respiration|haleine'],
 ];
 static function current(int $rid): ?array { return Database::one("SELECT * FROM games WHERE room_id=? ORDER BY id DESC LIMIT 1", [$rid]); }
 private static function shuffled(array $a, int $n): array { shuffle($a); return array_slice($a, 0, $n); }
 private static function norm(string $s): string {
  return trim(strtr(mb_strtolower($s), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c']));
 }
 static function start(int $rid, string $type, array $uids): int {
  if (!in_array($type, self::TYPES, true)) throw new InvalidArgumentException('Jeu inconnu');
  if (in_array($type, TwoPlayer::TYPES, true)) { // jeux à deux : exactement 2 joueurs ; celui qui commence change à chaque revanche
   if (count($uids) !== 2) throw new InvalidArgumentException('Ce jeu se joue à deux');
   if (Database::val("SELECT COUNT(*) FROM games WHERE room_id=? AND type=?", [$rid, $type]) % 2 === 1) $uids = array_reverse($uids);
  }
  Database::q("UPDATE games SET status='finished' WHERE room_id=? AND status='active'", [$rid]);
  $zero = array_fill_keys($uids, 0);
  $s = match ($type) {
   'rps' => ['round' => 1, 'total' => self::ROUNDS, 'scores' => $zero, 'pending' => new stdClass, 'last' => null],
   'pass_match' => ['items' => self::shuffled(self::PM, self::ROUNDS), 'idx' => 0, 'pending' => new stdClass, 'matches' => 0, 'history' => []],
   'riddle' => ['ids' => self::shuffled(array_keys(self::RIDDLES), self::ROUNDS), 'total' => self::ROUNDS, 'idx' => 0, 'scores' => $zero, 'feed' => []],
   'truth_dare' => ['order' => array_values($uids), 'turn' => 0, 'phase' => 'choose', 'kind' => null, 'prompt' => null],
   default => TwoPlayer::init($type, $uids),
  };
  Database::q("INSERT INTO games(room_id,type,state) VALUES(?,?,?)", [$rid, $type, json_encode($s)]);
  return (int)Database::pdo()->lastInsertId();
 }
 // Ce que le navigateur voit : les coups cachés des autres joueurs sont masqués, les réponses aux devinettes ne sont jamais envoyées.
 static function view(?array $g, int $uid): ?array {
  if (!$g) return null;
  $s = json_decode($g['state'], true);
  if (in_array($g['type'], TwoPlayer::TYPES, true)) return ['id' => (int)$g['id'], 'type' => $g['type'], 'status' => $g['status'], 'state' => TwoPlayer::view($g['type'], $s, $uid, $g['status'] === 'finished')];
  if (isset($s['pending'])) foreach ($s['pending'] as $u => $v) $s['pending'][$u] = ((int)$u === $uid) ? $v : true;
  if ($g['type'] === 'riddle') { $s['question'] = self::RIDDLES[$s['ids'][$s['idx']] ?? -1][0] ?? null; unset($s['ids']); }
  if ($g['type'] === 'truth_dare') $s['current'] = (int)$s['order'][$s['turn'] % count($s['order'])];
  return ['id' => (int)$g['id'], 'type' => $g['type'], 'status' => $g['status'], 'state' => $s];
 }
 static function move(int $rid, int $gid, int $uid, array $m, array $uids): array {
  $pdo = Database::pdo(); $pdo->beginTransaction();
  $g = Database::one("SELECT * FROM games WHERE id=? AND room_id=? FOR UPDATE", [$gid, $rid]);
  if (!$g || $g['status'] !== 'active') { $pdo->rollBack(); return ['error' => 'Ce jeu est terminé']; }
  $s = json_decode($g['state'], true); $done = false;
  $err = match ($g['type']) {
   'rps' => self::rps($s, $uid, $m, $uids, $done), 'pass_match' => self::passMatch($s, $uid, $m, $uids, $done),
   'riddle' => self::riddle($s, $uid, $m, $done), 'truth_dare' => self::truthDare($s, $uid, $m, $done),
   default => TwoPlayer::move($g['type'], $s, $uid, $m, $done),
  };
  if ($err) { $pdo->rollBack(); return ['error' => $err]; }
  Database::q("UPDATE games SET state=?,status=? WHERE id=?", [json_encode($s), $done ? 'finished' : 'active', $gid]);
  $pdo->commit();
  return ['ok' => true];
 }
 private static function rps(array &$s, int $uid, array $m, array $uids, bool &$done): ?string {
  $c = $m['choice'] ?? '';
  if (!in_array($c, ['rock', 'paper', 'scissors'], true)) return 'Choix invalide';
  if (isset($s['pending'][$uid])) return 'Tu as déjà joué ce tour';
  $s['pending'][$uid] = $c;
  if (count($s['pending']) >= count($uids)) {
   $set = array_values(array_unique(array_values($s['pending']))); $winners = [];
   if (count($set) === 2) { // 1 seul type de coup ou les 3 types = égalité
    $beats = ['rock' => 'scissors', 'paper' => 'rock', 'scissors' => 'paper'];
    $win = $beats[$set[0]] === $set[1] ? $set[0] : $set[1];
    foreach ($s['pending'] as $u => $ch) if ($ch === $win) $winners[] = (int)$u;
   }
   foreach ($winners as $w) $s['scores'][$w] = ($s['scores'][$w] ?? 0) + 1;
   $s['last'] = ['moves' => $s['pending'], 'winners' => $winners];
   $s['pending'] = new stdClass; $s['round']++;
   if ($s['round'] > $s['total']) $done = true; // fin des 12 manches
  }
  return null;
 }
 private static function passMatch(array &$s, int $uid, array $m, array $uids, bool &$done): ?string {
  $v = $m['vote'] ?? '';
  if (!in_array($v, ['pass', 'match'], true)) return 'Vote invalide';
  if (isset($s['pending'][$uid])) return 'Déjà voté';
  $s['pending'][$uid] = $v;
  if (count($s['pending']) >= count($uids)) {
   $ok = count(array_unique($s['pending'])) === 1 && $v === 'match';
   $s['history'][] = ['item' => $s['items'][$s['idx']], 'match' => $ok];
   if ($ok) $s['matches']++;
   $s['idx']++; $s['pending'] = new stdClass;
   if ($s['idx'] >= count($s['items'])) $done = true;
  }
  return null;
 }
 private static function riddle(array &$s, int $uid, array $m, bool &$done): ?string {
  $answers = explode('|', self::RIDDLES[$s['ids'][$s['idx']]][1]);
  if (!empty($m['skip'])) { // passer : la réponse est révélée et on passe à la suivante
   $s['feed'][] = ['uid' => $uid, 'text' => 'passe → ' . $answers[0], 'ok' => false]; $ok = null;
  } else {
   $raw = mb_substr(trim((string)($m['answer'] ?? '')), 0, 40);
   if ($raw === '') return 'Réponse vide';
   $ok = false; foreach ($answers as $a) if (str_contains(self::norm($raw), self::norm($a))) $ok = true;
   $s['feed'][] = ['uid' => $uid, 'text' => $raw, 'ok' => $ok];
   if ($ok) $s['scores'][$uid] = ($s['scores'][$uid] ?? 0) + 1;
  }
  $s['feed'] = array_slice($s['feed'], -6);
  if ($ok !== false) { $s['idx']++; if ($s['idx'] >= count($s['ids'])) $done = true; }
  return null;
 }
 private static function truthDare(array &$s, int $uid, array $m, bool &$done): ?string {
  $a = $m['action'] ?? '';
  if ($a === 'stop') { $done = true; return null; }
  if ((int)$s['order'][$s['turn'] % count($s['order'])] !== $uid) return 'Ce n’est pas ton tour';
  if ($a === 'choose' && $s['phase'] === 'choose') {
   $s['kind'] = ($m['value'] ?? '') === 'dare' ? 'dare' : 'truth';
   $list = $s['kind'] === 'dare' ? self::AC : self::VE; $s['prompt'] = $list[array_rand($list)]; $s['phase'] = 'answer';
  } elseif ($a === 'done' && $s['phase'] === 'answer') {
   $s['turn']++; $s['phase'] = 'choose'; $s['kind'] = null; $s['prompt'] = null;
  } else return 'Action invalide';
  return null;
 }
}
