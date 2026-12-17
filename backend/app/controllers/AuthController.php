<?php
final class AuthController extends Controller {
 private function session(int $id): array {
  return ['token' => Token::make($id), 'user' => User::pub(User::find($id)), 'avatars' => Config::get('avatars'), 'stickers' => Config::get('stickers')];
 }
 // Visiteur sans compte : profil « invité » (animal + prénom ivoirien) créé à la demande
 function guest() { $this->json($this->session(User::createGuest())); }
 function profile() { $m = $this->auth(); $this->json(['user' => User::pub($m), 'avatars' => Config::get('avatars'), 'stickers' => Config::get('stickers')]); }
 function login() {
  $in = $this->input(); $u = User::byEmail(strtolower(trim((string)($in['email'] ?? ''))));
  if (!$u || !password_verify((string)($in['password'] ?? ''), (string)$u['password_hash'])) $this->json(['error' => 'Email ou mot de passe incorrect'], 422);
  $this->json($this->session((int)$u['id']));
 }
 function register() {
  $in = $this->input(); $p = trim((string)($in['pseudo'] ?? '')); $e = strtolower(trim((string)($in['email'] ?? ''))); $pw = (string)($in['password'] ?? '');
  if (!preg_match('/^[A-Za-z0-9_À-ÿ]{3,20}$/u', $p)) $this->json(['error' => 'Pseudo : 3 à 20 caractères (lettres, chiffres, _)'], 422);
  if (!filter_var($e, FILTER_VALIDATE_EMAIL)) $this->json(['error' => 'Email invalide'], 422);
  if (strlen($pw) < 8) $this->json(['error' => 'Mot de passe : 8 caractères minimum'], 422);
  try {
   $cur = $this->me(); // un invité qui s'inscrit garde son profil (même identifiant)
   if ($cur && $cur['is_guest']) { User::upgrade((int)$cur['id'], $p, $e, $pw); $id = (int)$cur['id']; }
   else $id = User::create($p, $e, $pw);
  } catch (PDOException $x) {
   if ($x->getCode() !== '23000') throw $x;
   $this->json(['error' => 'Pseudo ou email déjà utilisé'], 422);
  }
  $this->json($this->session($id));
 }
}
