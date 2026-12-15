<?php
abstract class Controller {
 private ?array $user = null; private bool $loaded = false;
 protected function me(): ?array {
  if (!$this->loaded) {
   $this->loaded = true; $id = (int)($_SESSION['uid'] ?? 0); $this->user = null;
   if ($id) { // le profil est gardé 20 s en session : ça évite une requête SQL à chaque appel
    $c = $_SESSION['ucache'] ?? null;
    if ($c && $c['id'] === $id && $c['t'] > time() - 20) $this->user = $c['u'];
    else { $this->user = User::find($id); $_SESSION['ucache'] = ['id' => $id, 't' => time(), 'u' => $this->user]; }
   }
  }
  return $this->user;
 }
 // Libère le verrou de session : sans ça, les requêtes simultanées d'un même utilisateur (poll, envoi, vocal) se font attendre.
 protected function release(): void { if (session_status() === PHP_SESSION_ACTIVE) session_write_close(); }
 protected function wantsJson(): bool { return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'; }
 // Pas besoin d'être connecté : un visiteur sans compte reçoit automatiquement un profil « invité ».
 protected function auth(): array {
  $m = $this->me();
  if (!$m) {
   session_regenerate_id(true); $_SESSION['uid'] = User::createGuest(); $_SESSION['ping'] = 0; unset($_SESSION['ucache']);
   $this->loaded = false; $m = $this->me();
  }
  if (($_SESSION['ping'] ?? 0) < time() - 10) { User::touch((int)$m['id']); $_SESSION['ping'] = time(); }
  return $m;
 }
 protected function json(array $d, int $c = 200): never {
  http_response_code($c); header('Content-Type: application/json; charset=utf-8');
  echo json_encode($d, JSON_UNESCAPED_UNICODE); exit;
 }
 protected function redirect(string $p): never { header('Location: ' . BASE . $p); exit; }
 protected function csrf(): void {
  $t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
  if (!hash_equals($_SESSION['csrf'], (string)$t)) {
   if ($this->wantsJson()) $this->json(['error' => 'csrf'], 419);
   http_response_code(419); exit('Session expirée, recharge la page.');
  }
 }
 protected function input(): array {
  if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
   $d = json_decode(file_get_contents('php://input'), true); return is_array($d) ? $d : [];
  }
  return $_POST;
 }
 protected function view(string $v, array $d = []): void {
  $d['me'] = $this->me(); extract($d);
  ob_start(); require APP . "/views/$v.php"; $content = ob_get_clean();
  require APP . '/views/layout.php';
 }
 protected function payRequired(string $reason, string $msg): never {
  $this->json(['error' => $msg, 'pay' => BASE . '/subscription?reason=' . $reason], 402);
 }
}
