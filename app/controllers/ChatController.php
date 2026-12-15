<?php
final class ChatController extends Controller {
 const SLUG = ['jeu' => 'jeux', 'kouman' => 'kouman', 'ame' => 'ame-soeur'];
 private function guard(string $rid): array {
  $me = $this->auth();
  if (!Room::isMember((int)$rid, (int)$me['id'])) $this->json(['closed' => true], 403);
  return $me;
 }
 function room(string $rid) {
  $me = $this->auth();
  if (!Room::isMember((int)$rid, (int)$me['id'])) $this->redirect('/?fin=1');
  $room = Room::get((int)$rid);
  $stickers = array_map('basename', glob(ROOT . '/public/assets/stickers/*.{svg,png,webp}', GLOB_BRACE) ?: []);
  $this->view($room['kind'] === 'jeu' ? 'room_jeu' : 'room_chat', ['page' => 'room', 'rid' => (int)$rid, 'kind' => $room['kind'], 'slug' => self::SLUG[$room['kind']], 'stickers' => $stickers]);
 }
 function poll(string $rid) {
  $me = $this->auth(); $this->release();
  $members = Room::activeMembers((int)$rid); // une seule requête : salon actif + membres
  if (!in_array((int)$me['id'], array_map('intval', array_column($members, 'id')), true)) $this->json(['closed' => true]);
  $this->json(['closed' => false, 'messages' => Message::after((int)$rid, (int)($_GET['after'] ?? 0)),
   'members' => $members, 'game' => Game::view(Game::current((int)$rid), (int)$me['id'])]);
 }
 function typing(string $rid) { $this->csrf(); $me = $this->guard($rid); $this->release(); Room::typing((int)$rid, (int)$me['id']); $this->json(['ok' => true]); }
 function send(string $rid) {
  $this->csrf(); $me = $this->guard($rid); $in = $this->input();
  $type = $in['type'] ?? 'text'; $body = trim((string)($in['body'] ?? ''));
  if ($type === 'text') { if ($body === '' || mb_strlen($body) > 500) $this->json(['error' => 'Message invalide'], 400); }
  elseif ($type === 'sticker') { if (!preg_match('/^[\w-]+\.(svg|png|webp)$/', $body) || !is_file(ROOT . '/public/assets/stickers/' . $body)) $this->json(['error' => 'Sticker inconnu'], 400); }
  else $this->json(['error' => 'Type invalide'], 400);
  Message::add((int)$rid, (int)$me['id'], $type, $body);
  Database::q("UPDATE room_users SET typing_at=NULL WHERE room_id=? AND user_id=?", [$rid, $me['id']]);
  $this->json(['ok' => true]);
 }
 function voice(string $rid) {
  $this->csrf(); $me = $this->guard($rid);
  if (!$me['sub'] && Message::voiceToday((int)$me['id']) >= Config::get('free_voice_per_day'))
   $this->payRequired('voice', 'Tu as utilisé tes ' . Config::get('free_voice_per_day') . ' vocaux du jour');
  $f = $_FILES['audio'] ?? null;
  if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) $this->json(['error' => 'Fichier audio invalide (2 Mo max)'], 400);
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  $ext = ['audio/webm' => 'webm', 'video/webm' => 'webm', 'audio/ogg' => 'ogg', 'application/ogg' => 'ogg', 'audio/mp4' => 'm4a', 'video/mp4' => 'm4a', 'audio/x-m4a' => 'm4a', 'audio/mpeg' => 'mp3'][$mime] ?? null;
  if (!$ext) $this->json(['error' => 'Format audio non accepté'], 415);
  $name = bin2hex(random_bytes(16)) . '.' . $ext;
  move_uploaded_file($f['tmp_name'], ROOT . '/storage/voices/' . $name);
  Message::add((int)$rid, (int)$me['id'], 'voice', $name);
  $this->json(['ok' => true]);
 }
 // Les vocaux sont hors du dossier public : servis uniquement aux membres du salon.
 function audio(string $mid) {
  $me = $this->auth(); $this->release(); $m = Message::find((int)$mid);
  if (!$m || $m['type'] !== 'voice' || !Room::isMember((int)$m['room_id'], (int)$me['id']) || !preg_match('/^[a-f0-9]{32}\.(webm|ogg|m4a|mp3)$/', $m['body'])) { http_response_code(404); exit; }
  $file = ROOT . '/storage/voices/' . $m['body']; if (!is_file($file)) { http_response_code(404); exit; }
  $types = ['webm' => 'audio/webm', 'ogg' => 'audio/ogg', 'm4a' => 'audio/mp4', 'mp3' => 'audio/mpeg'];
  header('Content-Type: ' . $types[pathinfo($file, PATHINFO_EXTENSION)]); header('Cache-Control: private, max-age=3600'); header('Content-Length: ' . filesize($file));
  readfile($file);
 }
 // Quitter ou passer au suivant : si la discussion se termine, tous les messages sont effacés.
 function leave(string $rid) { $this->csrf(); $me = $this->auth(); Room::leave((int)$rid, (int)$me['id']); $this->json(['ok' => true]); }
 // Signaler : on garde uniquement les 30 derniers messages texte pour la modération, puis la discussion est effacée.
 function report(string $rid) {
  $this->csrf(); $me = $this->guard($rid);
  $snap = json_encode(Message::recentText((int)$rid, 30), JSON_UNESCAPED_UNICODE);
  foreach (Room::members((int)$rid) as $m) {
   if ((int)$m['id'] !== (int)$me['id']) Database::q("INSERT INTO reports(room_id,reporter_id,reported_id,snapshot) VALUES(?,?,?,?)", [$rid, $me['id'], $m['id'], $snap]);
  }
  Room::close((int)$rid);
  $this->json(['ok' => true]);
 }
}
