<?php
final class GameController extends Controller {
 private function guard(string $rid): array {
  $me = $this->auth();
  if (!Room::isMember((int)$rid, (int)$me['id'])) $this->json(['closed' => true], 403);
  return $me;
 }
 function start(string $rid) {
  $this->csrf(); $this->guard($rid);
  $type = (string)($this->input()['type'] ?? '');
  if (!in_array($type, Game::TYPES, true)) $this->json(['error' => 'Jeu inconnu'], 400);
  $uids = array_map('intval', array_column(Room::members((int)$rid), 'id'));
  try { $this->json(['id' => Game::start((int)$rid, $type, $uids)]); }
  catch (InvalidArgumentException $e) { $this->json(['error' => $e->getMessage()], 400); }
 }
 function move(string $rid) {
  $this->csrf(); $me = $this->guard($rid); $in = $this->input();
  $uids = array_map('intval', array_column(Room::members((int)$rid), 'id'));
  $r = Game::move((int)$rid, (int)($in['game_id'] ?? 0), (int)$me['id'], $in, $uids);
  $this->json($r, isset($r['error']) ? 400 : 200);
 }
}
