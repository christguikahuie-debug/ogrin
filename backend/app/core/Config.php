<?php
final class Config {
 private static array $c = [];
 static function loadEnv(string $f): void {
  if (!is_file($f)) return;
  foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
   if ($l[0] === '#' || !str_contains($l, '=')) continue;
   [$k, $v] = explode('=', $l, 2); putenv(trim($k) . '=' . trim($v));
  }
 }
 static function get(string $k) { if (!self::$c) self::$c = require ROOT . '/config/config.php'; return self::$c[$k]; }
}
