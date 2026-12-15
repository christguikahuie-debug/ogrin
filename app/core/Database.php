<?php
final class Database {
 private static ?PDO $pdo = null;
 static function pdo(): PDO {
  if (!self::$pdo) {
   $c = Config::get('db');
   self::$pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
  }
  return self::$pdo;
 }
 static function q(string $sql, array $p = []): PDOStatement { $s = self::pdo()->prepare($sql); $s->execute($p); return $s; }
 static function all(string $sql, array $p = []): array { return self::q($sql, $p)->fetchAll(); }
 static function one(string $sql, array $p = []): ?array { return self::q($sql, $p)->fetch() ?: null; }
 static function val(string $sql, array $p = []) { return self::q($sql, $p)->fetchColumn(); }
}
