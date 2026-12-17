<?php
final class Subscription {
 static function create(int $uid, string $plan): array {
  $p = Config::get('plans')[$plan] ?? null;
  if (!$p) throw new InvalidArgumentException('Plan inconnu');
  $ref = bin2hex(random_bytes(12));
  Database::q("INSERT INTO subscriptions(user_id,plan,amount,reference) VALUES(?,?,?,?)", [$uid, $plan, $p['amount'], $ref]);
  return ['ref' => $ref, 'amount' => $p['amount']];
 }
 static function activate(string $ref, ?int $uid = null): bool {
  $r = Database::one("SELECT * FROM subscriptions WHERE reference=? AND status='pending'" . ($uid !== null ? " AND user_id=?" : ""), $uid !== null ? [$ref, $uid] : [$ref]);
  if (!$r) return false;
  $days = (int)Config::get('plans')[$r['plan']]['days'];
  Database::q("UPDATE subscriptions SET status='active',starts_at=NOW(),ends_at=NOW()+INTERVAL ? DAY WHERE id=?", [$days, $r['id']]);
  return true;
 }
}
