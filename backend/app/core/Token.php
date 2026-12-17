<?php
// Jeton de connexion signé (HMAC-SHA256) : il contient l'identifiant de l'utilisateur et une date d'expiration.
// Rien n'est stocké sur le serveur : les connexions survivent aux redémarrages de Render.
final class Token {
 static function make(int $uid, int $ttl = 2592000): string { // 30 jours
  $p = self::b64(json_encode(['u' => $uid, 'e' => time() + $ttl]));
  return $p . '.' . self::sig($p);
 }
 static function read(string $t): ?int {
  if ($t === '' || !str_contains($t, '.')) return null;
  [$p, $s] = explode('.', $t, 2);
  if (!hash_equals(self::sig($p), $s)) return null;
  $d = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
  return (is_array($d) && ($d['e'] ?? 0) > time()) ? (int)$d['u'] : null;
 }
 private static function sig(string $p): string {
  $k = Config::get('secret');
  if ($k === '') throw new RuntimeException('APP_SECRET manquant dans la configuration');
  return self::b64(hash_hmac('sha256', $p, $k, true));
 }
 private static function b64(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
}
