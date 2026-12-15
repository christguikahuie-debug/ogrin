<?php
final class SubscriptionController extends Controller {
 function index() {
  $me = $this->auth();
  if ($me['is_guest']) $_SESSION['after_login'] = BASE . '/subscription';
  $this->view('subscription', ['guest' => (bool)$me['is_guest'], 'plans' => Config::get('plans'), 'cur' => Config::get('currency'), 'reason' => $_GET['reason'] ?? '']);
 }
 function checkout() {
  $this->csrf(); $me = $this->auth();
  if ($me['is_guest']) $this->redirect('/subscription');
  try {
   $s = Subscription::create((int)$me['id'], (string)($_POST['plan'] ?? ''));
   header('Location: ' . PaymentGateway::checkoutUrl($s['ref'], $s['amount'], $me)); exit;
  } catch (Throwable $x) { http_response_code(400); exit('Paiement indisponible : ' . e($x->getMessage())); }
 }
 // Appelé par le fournisseur de paiement (pas de session ni de CSRF : authentification par signature HMAC).
 function webhook() {
  $raw = file_get_contents('php://input');
  if (!PaymentGateway::validSignature($raw, $_SERVER['HTTP_X_SIGNATURE'] ?? '')) $this->json(['error' => 'signature'], 401);
  $d = json_decode($raw, true);
  if (($d['status'] ?? '') === 'paid' && !empty($d['reference'])) Subscription::activate((string)$d['reference']);
  $this->json(['ok' => true]);
 }
 // Simulation du paiement : uniquement en APP_ENV=dev.
 function devConfirm(string $ref) {
  $this->auth();
  if (Config::get('env') !== 'dev') { http_response_code(404); exit; }
  Subscription::activate($ref); unset($_SESSION['ucache']); $this->redirect('/lobby');
 }
 // Tentative de capture détectée côté navigateur : on la journalise ; un non-abonné est envoyé vers la page de paiement.
 function capture() {
  $this->csrf(); $me = $this->auth();
  Database::q("INSERT INTO security_events(user_id) VALUES(?)", [$me['id']]);
  $this->json($me['sub'] ? ['ok' => true] : ['redirect' => BASE . '/subscription?reason=capture']);
 }
}
