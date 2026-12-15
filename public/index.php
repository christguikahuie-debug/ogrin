<?php
declare(strict_types=1);
if (PHP_SAPI === 'cli-server') { $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); if (is_file($f)) return false; }
define('ROOT', dirname(__DIR__)); define('APP', ROOT . '/app');
define('BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));
if (trim((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') === 'health') { header('Content-Type: text/plain'); echo 'ok'; exit; } // contrôle de santé Render : sans session ni base
spl_autoload_register(function ($c) { foreach (['core', 'models', 'controllers'] as $d) { $f = APP . "/$d/$c.php"; if (is_file($f)) { require $f; return; } } });
require APP . '/core/helpers.php';
Config::loadEnv(ROOT . '/config/.env');
session_set_cookie_params(['lifetime' => 2592000, 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']);
ini_set('session.gc_maxlifetime', '2592000');
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
header('X-Frame-Options: DENY'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin');

$uri = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (BASE !== '' && str_starts_with($uri, BASE)) $uri = substr($uri, strlen(BASE));
$path = trim($uri, '/');
if ($path === 'index.php' || str_starts_with($path, 'index.php/')) $path = trim(substr($path, 9), '/'); // accepte aussi /ogrin/public/index.php
$path = $path ?: 'home';
$method = $_SERVER['REQUEST_METHOD'];

$routes = [
 'GET home' => ['HomeController', 'index'], 'GET lobby' => ['HomeController', 'index'],
 'GET login' => ['AuthController', 'login'], 'POST login' => ['AuthController', 'doLogin'],
 'GET register' => ['AuthController', 'register'], 'POST register' => ['AuthController', 'doRegister'],
 'POST logout' => ['AuthController', 'logout'],
 'GET (jeux|kouman|ame-soeur)' => ['LobbyController', 'page'], 'POST lobby/join' => ['LobbyController', 'join'],
 'GET lobby/status' => ['LobbyController', 'status'], 'POST lobby/cancel' => ['LobbyController', 'cancel'],
 'POST invite/create' => ['LobbyController', 'invite'], 'GET invite/join/(\w{10})' => ['LobbyController', 'acceptInvite'],
 'GET room/(\d+)' => ['ChatController', 'room'], 'GET room/(\d+)/poll' => ['ChatController', 'poll'],
 'POST room/(\d+)/send' => ['ChatController', 'send'], 'POST room/(\d+)/typing' => ['ChatController', 'typing'],
 'POST room/(\d+)/voice' => ['ChatController', 'voice'], 'POST room/(\d+)/leave' => ['ChatController', 'leave'],
 'POST room/(\d+)/report' => ['ChatController', 'report'], 'GET audio/(\d+)' => ['ChatController', 'audio'],
 'POST room/(\d+)/ai' => ['AiController', 'suggest'],
 'POST room/(\d+)/game/start' => ['GameController', 'start'], 'POST room/(\d+)/game/move' => ['GameController', 'move'],
 'GET subscription' => ['SubscriptionController', 'index'], 'POST subscription/checkout' => ['SubscriptionController', 'checkout'],
 'POST subscription/webhook' => ['SubscriptionController', 'webhook'], 'GET subscription/confirm/(\w{24})' => ['SubscriptionController', 'devConfirm'],
 'POST security/capture' => ['SubscriptionController', 'capture'],
];
foreach ($routes as $k => [$ctl, $act]) {
 [$m, $p] = explode(' ', $k, 2);
 if ($m === $method && preg_match('#^' . $p . '$#', $path, $mm)) { array_shift($mm); (new $ctl)->$act(...$mm); exit; }
}
http_response_code(404); echo 'Page introuvable';
