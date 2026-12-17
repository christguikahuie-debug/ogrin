<?php
final class Message {
 static function add(int $rid, int $uid, string $type, string $body): int {
  Database::q("INSERT INTO messages(room_id,user_id,type,body) VALUES(?,?,?,?)", [$rid, $uid, $type, $body]);
  return (int)Database::pdo()->lastInsertId();
 }
 static function after(int $rid, int $after): array {
  return Database::all("SELECT m.id,m.user_id,m.type,m.body,u.pseudo,u.avatar FROM messages m JOIN users u ON u.id=m.user_id WHERE m.room_id=? AND m.id>? ORDER BY m.id LIMIT 100", [$rid, $after]);
 }
 static function find(int $id): ?array { return Database::one("SELECT * FROM messages WHERE id=?", [$id]); }
 static function voiceToday(int $uid): int {
  return (int)Database::val("SELECT COUNT(*) FROM messages WHERE user_id=? AND type='voice' AND created_at >= CURDATE()", [$uid]);
 }
 static function recentText(int $rid, int $n = 10): array {
  return array_reverse(Database::all("SELECT user_id,body FROM messages WHERE room_id=? AND type='text' ORDER BY id DESC LIMIT " . (int)$n, [$rid]));
 }
}
