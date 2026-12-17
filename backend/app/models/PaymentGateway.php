<?php
// Passerelle de paiement. En "dev", le paiement est simulé.
// En production : branche CinetPay, Wave, Orange Money, etc. dans checkoutUrl(),
// puis fais appeler POST /subscription/webhook par le fournisseur (signature HMAC-SHA256 dans X-Signature).
final class PaymentGateway {
 // Renvoie l'adresse de paiement du fournisseur, ou null en mode test (APP_ENV=dev : le frontend confirme lui-même).
 static function checkoutUrl(string $ref, int $amount, array $user): ?string {
  if (Config::get('env') === 'dev') return null;
  throw new RuntimeException('Passerelle de paiement non configurée');
 }
 static function validSignature(string $raw, string $sig): bool {
  return hash_equals(hash_hmac('sha256', $raw, Config::get('webhook_secret')), $sig);
 }
}
