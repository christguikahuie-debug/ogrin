<?php
final class User {
 const NOMS = ['Kouassi', 'Kouadio', 'Kouamé', 'Koffi', 'Yao', 'Konan', 'Kobenan', 'Aya', 'Adjoua', 'Akissi', 'Affoué', 'Amenan', 'Ahou', 'Amoin',
  'Bamba', 'Soro', 'Koné', 'Dosso', 'Ouattara', 'Coulibaly', 'Traoré', 'Diabaté', 'Fofana', 'Aminata', 'Fatoumata', 'Mariam', 'Zadi', 'Gnahoré', 'Tapé', 'Brou'];
 static function create(string $pseudo, string $email, string $pass): int {
  Database::q("INSERT INTO users(pseudo,email,password_hash,avatar,last_seen) VALUES(?,?,?,?,NOW())", [$pseudo, $email, password_hash($pass, PASSWORD_DEFAULT), random_int(0, count(Config::get('avatars')) - 1)]);
  return (int)Database::pdo()->lastInsertId();
 }
 // Visiteur sans compte : profil temporaire créé automatiquement (pseudo aléatoire, sans email ni mot de passe).
 static function createGuest(): int {
  $free = count(Config::get('avatars'));
  for ($i = 0; $i < 8; $i++) {
   try {
    $pseudo = self::NOMS[array_rand(self::NOMS)] . '_' . random_int(10, 9999); // ex. Kouassi_472
    Database::q("INSERT INTO users(pseudo,avatar,is_guest,last_seen) VALUES(?,?,1,NOW())", [$pseudo, random_int(0, $free - 1)]); // animal gratuit
    return (int)Database::pdo()->lastInsertId();
   } catch (PDOException $e) { /* pseudo déjà pris : on réessaie */ }
  }
  throw new RuntimeException('Impossible de créer un invité');
 }
 // Un invité qui crée un compte garde le même identifiant (avatar, salon en cours...).
 static function upgrade(int $id, string $pseudo, string $email, string $pass): void {
  Database::q("UPDATE users SET pseudo=?,email=?,password_hash=?,is_guest=0 WHERE id=? AND is_guest=1", [$pseudo, $email, password_hash($pass, PASSWORD_DEFAULT), $id]);
 }
 // Ce que le navigateur a le droit de voir de son propre profil
 static function pub(array $u): array {
  return ['id' => (int)$u['id'], 'pseudo' => $u['pseudo'], 'avatar' => (int)$u['avatar'], 'is_guest' => (bool)$u['is_guest'],
   'sub' => (bool)$u['sub'], 'sex' => $u['sex'], 'adult_ok' => (bool)$u['adult_ok']];
 }
 static function byEmail(string $e): ?array { return Database::one("SELECT * FROM users WHERE email=?", [$e]); }
 static function find(int $id): ?array {
  return Database::one("SELECT u.id,u.pseudo,u.avatar,u.is_guest,u.sex,u.adult_ok,COALESCE(TIMESTAMPDIFF(SECOND,u.last_seen,NOW()),999) AS idle,EXISTS(SELECT 1 FROM subscriptions s WHERE s.user_id=u.id AND s.status='active' AND s.ends_at>NOW()) AS sub FROM users u WHERE u.id=?", [$id]);
 }
 static function touch(int $id): void { Database::q("UPDATE users SET last_seen=NOW() WHERE id=?", [$id]); }
 // Présence : est « en ligne » (invités compris) toute personne vue sur le site depuis moins de 40 secondes.
 static function online(): int { return (int)Database::val("SELECT COUNT(*) FROM users WHERE last_seen > NOW() - INTERVAL 40 SECOND"); }
 static function setSex(int $id, string $sex): void { Database::q("UPDATE users SET sex=?,adult_ok=1 WHERE id=?", [$sex, $id]); }
}
