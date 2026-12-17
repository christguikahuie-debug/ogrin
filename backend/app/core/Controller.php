<?php
// Contrôleur de base d'une API JSON : authentification par jeton "Bearer", réponses JSON.
abstract class Controller {
 private ?array $user = null; private bool $loaded = false;
 private function bearer(): string {
  $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
  if ($h === '' && function_exists('getallheaders')) foreach (getallheaders() as $k => $v) if (strtolower($k) === 'authorization') $h = $v;
  return preg_match('/^Bearer\s+(\S+)$/i', $h, $m) ? $m[1] : '';
 }
 protected function me(): ?array {
  if (!$this->loaded) {
   $this->loaded = true; $uid = Token::read($this->bearer());
   $this->user = $uid ? User::find($uid) : null;
   if ($this->user && (int)$this->user['idle'] >= 10) User::touch((int)$this->user['id']); // présence : au plus une écriture toutes les 10 s
  }
  return $this->user;
 }
 protected function auth(): array { $m = $this->me(); if (!$m) $this->json(['error' => 'auth'], 401); return $m; }
 protected function json(array $d, int $c = 200): never {
  http_response_code($c); header('Content-Type: application/json; charset=utf-8');
  echo json_encode($d, JSON_UNESCAPED_UNICODE); exit;
 }
 protected function input(): array {
  if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
   $d = json_decode(file_get_contents('php://input'), true); return is_array($d) ? $d : [];
  }
  return $_POST;
 }
 // 402 : le frontend envoie l'utilisateur vers la page d'abonnement
 protected function payRequired(string $reason, string $msg): never { $this->json(['error' => $msg, 'pay' => true, 'reason' => $reason], 402); }
}
