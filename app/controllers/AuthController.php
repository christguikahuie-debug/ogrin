<?php
final class AuthController extends Controller {
 function login() { $this->view('auth/login', ['err' => null]); }
 function register() { $this->view('auth/register', ['err' => null]); }
 function doLogin() {
  $this->csrf();
  $u = User::byEmail(strtolower(trim($_POST['email'] ?? '')));
  if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) { $this->view('auth/login', ['err' => 'Email ou mot de passe incorrect']); return; }
  $this->open((int)$u['id']);
 }
 function doRegister() {
  $this->csrf();
  $p = trim($_POST['pseudo'] ?? ''); $e = strtolower(trim($_POST['email'] ?? '')); $pw = (string)($_POST['password'] ?? '');
  $err = null;
  if (!preg_match('/^[A-Za-z0-9_À-ÿ]{3,20}$/u', $p)) $err = 'Pseudo : 3 à 20 caractères (lettres, chiffres, _)';
  elseif (!filter_var($e, FILTER_VALIDATE_EMAIL)) $err = 'Email invalide';
  elseif (strlen($pw) < 8) $err = 'Mot de passe : 8 caractères minimum';
  if (!$err) {
   try {
    $cur = $this->me();
    if ($cur && $cur['is_guest']) { User::upgrade((int)$cur['id'], $p, $e, $pw); $this->open((int)$cur['id']); }
    $this->open(User::create($p, $e, $pw));
   } catch (PDOException $x) { $err = 'Pseudo ou email déjà utilisé'; }
  }
  $this->view('auth/register', ['err' => $err]);
 }
 private function open(int $id): never {
  session_regenerate_id(true);
  $_SESSION['uid'] = $id; $_SESSION['csrf'] = bin2hex(random_bytes(16)); unset($_SESSION['ucache']);
  $to = $_SESSION['after_login'] ?? null; unset($_SESSION['after_login']);
  header('Location: ' . ($to && (str_starts_with($to, BASE . '/invite/join/') || $to === BASE . '/subscription') ? $to : BASE . '/lobby')); exit;
 }
 function logout() { $this->csrf(); session_destroy(); $this->redirect('/login'); }
}
