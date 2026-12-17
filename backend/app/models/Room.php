<?php
final class Room {
 static function get(int $rid): ?array { return Database::one("SELECT * FROM rooms WHERE id=?", [$rid]); }
 static function activeFor(int $uid): ?array {
  return Database::one("SELECT r.* FROM rooms r JOIN room_users ru ON ru.room_id=r.id WHERE ru.user_id=? AND r.status='active' ORDER BY r.id DESC LIMIT 1", [$uid]);
 }
 static function isMember(int $rid, int $uid): bool {
  return (bool)Database::val("SELECT COUNT(*) FROM room_users ru JOIN rooms r ON r.id=ru.room_id WHERE ru.room_id=? AND ru.user_id=? AND r.status='active'", [$rid, $uid]);
 }
 static function members(int $rid): array {
  return Database::all("SELECT u.id,u.pseudo,u.avatar,(ru.typing_at > NOW() - INTERVAL 4 SECOND) AS typing FROM room_users ru JOIN users u ON u.id=ru.user_id WHERE ru.room_id=? ORDER BY ru.joined_at,u.id", [$rid]);
 }
 static function activeMembers(int $rid): array {
  return Database::all("SELECT u.id,u.pseudo,u.avatar,(ru.typing_at > NOW() - INTERVAL 4 SECOND) AS typing,r.kind FROM rooms r JOIN room_users ru ON ru.room_id=r.id JOIN users u ON u.id=ru.user_id WHERE r.id=? AND r.status='active' ORDER BY ru.joined_at,u.id", [$rid]);
 }
 static function typing(int $rid, int $uid): void { Database::q("UPDATE room_users SET typing_at=NOW() WHERE room_id=? AND user_id=?", [$rid, $uid]); }
 // ---- Appariement : file d'attente + verrou MySQL. kind = jeu | kouman | ame (âme sœur : 1 homme + 1 femme)
 // $priority : l'utilisateur dont l'interlocuteur est parti passe devant les autres (il est jumelé au prochain utilisateur libre).
 static function enqueue(int $uid, string $kind, string $mode, ?string $sex, bool $priority = false): void {
  if (self::activeFor($uid)) return;
  Database::q("REPLACE INTO queue(user_id,kind,mode,sex,joined_at) VALUES(?,?,?,?,NOW() - INTERVAL ? SECOND)", [$uid, $kind, $mode, $sex, $priority ? 30 : 0]);
  self::tryMatch($kind, $mode);
 }
 static function queued(int $uid): ?array { return Database::one("SELECT kind,mode FROM queue WHERE user_id=?", [$uid]); }
 static function dequeue(int $uid): void { Database::q("DELETE FROM queue WHERE user_id=?", [$uid]); }
 static function tryMatch(string $kind, string $mode): void {
  $need = $mode === 'trio' ? 3 : 2;
  self::purgeStale(); // limité à une fois toutes les 30 secondes
  // sortie rapide, sans verrou, quand il n'y a pas assez de monde dans la file
  if ($kind === 'ame') { if ((int)Database::val("SELECT COUNT(DISTINCT sex) FROM queue WHERE kind='ame'") < 2) return; }
  elseif ((int)Database::val("SELECT COUNT(*) FROM queue WHERE kind=? AND mode=?", [$kind, $mode]) < $need) return;
  $locked = true;
  try { Database::q("SELECT GET_LOCK('ogrin_match',3)"); } catch (PDOException $e) { $locked = false; }
  try {
   Database::q("DELETE q FROM queue q JOIN users u ON u.id=q.user_id WHERE u.last_seen < NOW() - INTERVAL 40 SECOND");
   if ($kind === 'ame') {
    $h = Database::val("SELECT user_id FROM queue WHERE kind='ame' AND sex='homme' ORDER BY joined_at LIMIT 1");
    $f = Database::val("SELECT user_id FROM queue WHERE kind='ame' AND sex='femme' ORDER BY joined_at LIMIT 1");
    if (!$h || !$f) return;
    $ids = [(int)$h, (int)$f]; $mode = 'duel';
   } else {
    $ids = Database::q("SELECT user_id FROM queue WHERE kind=? AND mode=? ORDER BY joined_at,user_id LIMIT $need", [$kind, $mode])->fetchAll(PDO::FETCH_COLUMN);
    if (count($ids) < $need) return;
   }
   $pdo = Database::pdo(); $pdo->beginTransaction();
   foreach ($ids as $id) { // on réserve les joueurs : si quelqu'un les a déjà pris, on annule
    if (Database::q("DELETE FROM queue WHERE user_id=?", [$id])->rowCount() !== 1) { $pdo->rollBack(); return; }
   }
   Database::q("INSERT INTO rooms(kind,mode,status) VALUES(?,?,'active')", [$kind, $mode]);
   $rid = (int)$pdo->lastInsertId();
   foreach ($ids as $id) Database::q("INSERT INTO room_users(room_id,user_id) VALUES(?,?)", [$rid, $id]);
   $pdo->commit();
  } finally { if ($locked) { try { Database::q("SELECT RELEASE_LOCK('ogrin_match')"); } catch (PDOException $e) {} } }
 }
 // ---- Fin de discussion : tout est effacé (messages, vocaux, parties).
 static function close(int $rid): void {
  foreach (Database::q("SELECT body FROM messages WHERE room_id=? AND type='voice'", [$rid])->fetchAll(PDO::FETCH_COLUMN) as $f) {
   $p = ROOT . '/storage/voices/' . basename($f); if (is_file($p)) @unlink($p);
  }
  Database::q("DELETE FROM messages WHERE room_id=?", [$rid]);
  Database::q("DELETE FROM games WHERE room_id=?", [$rid]);
  Database::q("UPDATE rooms SET status='closed' WHERE id=?", [$rid]);
 }
 // Salons abandonnés (plus personne vu depuis 2 minutes, ex. onglet fermé) : fermés et effacés.
 static function purgeStale(): void {
  $f = ROOT . '/storage/.purge';
  if (is_file($f) && time() - filemtime($f) < 30) return;
  @touch($f);
  $ids = Database::q("SELECT r.id FROM rooms r WHERE r.status IN ('active','open') AND NOT EXISTS (SELECT 1 FROM room_users ru JOIN users u ON u.id=ru.user_id WHERE ru.room_id=r.id AND u.last_seen > NOW() - INTERVAL 2 MINUTE)")->fetchAll(PDO::FETCH_COLUMN);
  foreach ($ids as $id) self::close((int)$id);
 }
 static function leave(int $rid, int $uid): void {
  Database::q("DELETE FROM room_users WHERE room_id=? AND user_id=?", [$rid, $uid]);
  if (count(self::members($rid)) < 2) self::close($rid);
 }
 // ---- Invitations : lien anonyme
 static function createInvite(int $uid): string {
  $pdo = Database::pdo(); $pdo->beginTransaction();
  Database::q("INSERT INTO rooms(kind,mode,status) VALUES('kouman','duel','open')");
  $rid = (int)$pdo->lastInsertId();
  Database::q("INSERT INTO room_users(room_id,user_id) VALUES(?,?)", [$rid, $uid]);
  $code = substr(bin2hex(random_bytes(8)), 0, 10);
  Database::q("INSERT INTO invites(code,inviter_id,room_id) VALUES(?,?,?)", [$code, $uid, $rid]);
  $pdo->commit();
  return $code;
 }
 static function acceptInvite(string $code, int $uid): ?int {
  $pdo = Database::pdo(); $pdo->beginTransaction();
  $i = Database::one("SELECT i.*, r.status AS rstatus FROM invites i JOIN rooms r ON r.id=i.room_id WHERE i.code=? AND i.used_by IS NULL AND i.created_at > NOW() - INTERVAL 1 DAY FOR UPDATE", [$code]);
  if (!$i || $i['rstatus'] !== 'open' || (int)$i['inviter_id'] === $uid) { $pdo->rollBack(); return null; }
  Database::q("INSERT IGNORE INTO room_users(room_id,user_id) VALUES(?,?)", [$i['room_id'], $uid]);
  Database::q("UPDATE rooms SET status='active' WHERE id=? AND status='open'", [$i['room_id']]);
  Database::q("UPDATE invites SET used_by=? WHERE code=?", [$uid, $code]);
  $pdo->commit();
  return (int)$i['room_id'];
 }
}
