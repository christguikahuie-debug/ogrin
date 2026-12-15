<?php
final class LobbyController extends Controller {
 const SLUG = ['jeux' => 'jeu', 'kouman' => 'kouman', 'ame-soeur' => 'ame'];
 function page(string $slug) {
  $this->auth();
  $this->view('match', ['kind' => self::SLUG[$slug], 'online' => User::online()]);
 }
 function join() {
  $this->csrf(); $me = $this->auth(); $in = $this->input();
  $kind = $in['kind'] ?? ''; $mode = $in['mode'] ?? 'duel'; $sex = null;
  if (!in_array($kind, ['jeu', 'kouman', 'ame'], true)) $this->json(['error' => 'Choix invalide'], 400);
  if ($kind !== 'kouman') $mode = 'duel';
  if (!in_array($mode, ['duel', 'trio'], true)) $this->json(['error' => 'Mode invalide'], 400);
  if ($kind === 'ame') { // Âme sœur : sexe obligatoire + déclaration de majorité
   $sex = $in['sex'] ?? '';
   if (!in_array($sex, ['homme', 'femme'], true)) $this->json(['error' => 'Indique d’abord si tu es un homme ou une femme.'], 400);
   if (empty($in['adult']) && !$me['adult_ok']) $this->json(['error' => 'Cette section est réservée aux personnes de 18 ans et plus.'], 400);
   User::setSex((int)$me['id'], $sex); unset($_SESSION['ucache']);
  }
  Room::enqueue((int)$me['id'], $kind, $mode, $sex, !empty($in['priority']));
  $this->json(['ok' => true]);
 }
 function status() {
  $me = $this->auth(); $uid = (int)$me['id']; $this->release();
  if ($room = Room::activeFor($uid)) $this->json(['room' => (int)$room['id']]);
  $q = Room::queued($uid);
  if ($q) { Room::tryMatch($q['kind'], $q['mode']); if ($room = Room::activeFor($uid)) $this->json(['room' => (int)$room['id']]); }
  $this->json(['room' => null, 'queued' => (bool)$q, 'online' => User::online()]);
 }
 function cancel() { $this->csrf(); $me = $this->auth(); Room::dequeue((int)$me['id']); $this->json(['ok' => true]); }
 function invite() {
  $this->csrf(); $me = $this->auth();
  $code = Room::createInvite((int)$me['id']);
  $this->json(['url' => Config::get('app_url') . BASE . '/invite/join/' . $code]);
 }
 function acceptInvite(string $code) {
  $me = $this->auth();
  $rid = Room::acceptInvite($code, (int)$me['id']);
  $this->redirect($rid ? '/room/' . $rid : '/');
 }
}
