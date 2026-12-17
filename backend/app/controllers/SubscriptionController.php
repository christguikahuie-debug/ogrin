<?php
final class SubscriptionController extends Controller {
 function plans() { $this->json(['plans' => Config::get('plans'), 'currency' => Config::get('currency')]); }
 function checkout() {
  $me = $this->auth();
  if ($me['is_guest']) $this->json(['error' => 'Crée d’abord un compte pour t’abonner.', 'need_account' => true], 403);
  try {
   $s = Subscription::create((int)$me['id'], (string)($this->input()['plan'] ?? ''));
   $url = PaymentGateway::checkoutUrl($s['ref'], $s['amount'], $me);
   $this->json(['ref' => $s['ref'], 'url' => $url, 'dev' => $url === null]);
  } catch (InvalidArgumentException $x) { $this->json(['error' => 'Forfait inconnu'], 422);
  } catch (RuntimeException $x) { $this->json(['error' => 'Paiement indisponible pour le moment'], 503); }
 }
 // Simulation du paiement : uniquement en APP_ENV=dev, et seulement pour sa propre commande.
 function confirm() {
  $me = $this->auth();
  if (Config::get('env') !== 'dev') { http_response_code(404); exit; }
  $this->json(['ok' => Subscription::activate((string)($this->input()['ref'] ?? ''), (int)$me['id'])]);
 }
 // Appelé par le fournisseur de paiement (pas de jeton : authentification par signature HMAC).
 function webhook() {
  $raw = file_get_contents('php://input');
  if (!PaymentGateway::validSignature($raw, $_SERVER['HTTP_X_SIGNATURE'] ?? '')) $this->json(['error' => 'signature'], 401);
  $d = json_decode($raw, true);
  if (($d['status'] ?? '') === 'paid' && !empty($d['reference'])) Subscription::activate((string)$d['reference']);
  $this->json(['ok' => true]);
 }
 // Tentative de capture détectée côté navigateur : journalisée ; un non-abonné est envoyé vers la page d'abonnement.
 function capture() {
  $me = $this->auth();
  Database::q("INSERT INTO security_events(user_id) VALUES(?)", [$me['id']]);
  $this->json($me['sub'] ? ['ok' => true] : ['pay' => true, 'reason' => 'capture']);
 }
}
