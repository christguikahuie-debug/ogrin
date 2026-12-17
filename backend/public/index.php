<?php
declare(strict_types=1);
// API O'GRIN : point d'entrée unique. Ne renvoie que du JSON ; le site (HTML/CSS/JS) est dans le dossier frontend.
define('ROOT', dirname(__DIR__)); define('APP', ROOT . '/app');
define('BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));
$uri = (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (BASE !== '' && str_starts_with($uri, BASE)) $uri = substr($uri, strlen(BASE));
$path = trim($uri, '/');
if ($path === 'index.php' || str_starts_with($path, 'index.php/')) $path = trim(substr($path, 9), '/'); // accepte aussi /index.php/...
if ($path === 'health') { header('Content-Type: text/plain'); echo 'ok'; exit; } // contrôle de santé Render : sans base de données
$path = $path ?: 'home';
$method = $_SERVER['REQUEST_METHOD'];

spl_autoload_register(function ($c) { foreach (['core', 'models', 'controllers'] as $d) { $f = APP . "/$d/$c.php"; if (is_file($f)) { require $f; return; } } });
Config::loadEnv(ROOT . '/config/.env');
set_exception_handler(function (Throwable $e) {
 error_log((string)$e); http_response_code(500); header('Content-Type: application/json; charset=utf-8');
 echo json_encode(['error' => 'Erreur serveur']);
});

// CORS : seuls les sites listés dans FRONTEND_URL peuvent appeler l'API depuis un navigateur
$origin = rtrim($_SERVER['HTTP_ORIGIN'] ?? '', '/');
if ($origin !== '' && in_array($origin, Config::get('frontend_urls'), true)) {
 header('Access-Control-Allow-Origin: ' . $origin); header('Vary: Origin');
 header('Access-Control-Allow-Headers: Authorization, Content-Type'); header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
 header('Access-Control-Max-Age: 86400');
}
if ($method === 'OPTIONS') { http_response_code(204); exit; }
header('X-Content-Type-Options: nosniff');

$routes = [
 'GET home' => ['HomeController', 'index'],
 'POST auth/guest' => ['AuthController', 'guest'], 'GET auth/me' => ['AuthController', 'profile'],
 'POST auth/login' => ['AuthController', 'login'], 'POST auth/register' => ['AuthController', 'register'],
 'POST lobby/join' => ['LobbyController', 'join'], 'GET lobby/status' => ['LobbyController', 'status'], 'POST lobby/cancel' => ['LobbyController', 'cancel'],
 'POST invite/create' => ['LobbyController', 'invite'], 'POST invite/accept' => ['LobbyController', 'acceptInvite'],
 'GET room/(\d+)/poll' => ['ChatController', 'poll'],
 'POST room/(\d+)/send' => ['ChatController', 'send'], 'POST room/(\d+)/typing' => ['ChatController', 'typing'],
 'POST room/(\d+)/voice' => ['ChatController', 'voice'], 'POST room/(\d+)/leave' => ['ChatController', 'leave'],
 'POST room/(\d+)/report' => ['ChatController', 'report'], 'GET audio/(\d+)' => ['ChatController', 'audio'],
 'POST room/(\d+)/ai' => ['AiController', 'suggest'],
 'POST room/(\d+)/game/start' => ['GameController', 'start'], 'POST room/(\d+)/game/move' => ['GameController', 'move'],
 'GET subscription/plans' => ['SubscriptionController', 'plans'], 'POST subscription/checkout' => ['SubscriptionController', 'checkout'],
 'POST subscription/confirm' => ['SubscriptionController', 'confirm'], 'POST subscription/webhook' => ['SubscriptionController', 'webhook'],
 'POST security/capture' => ['SubscriptionController', 'capture'],
];
foreach ($routes as $k => [$ctl, $act]) {
 [$m, $p] = explode(' ', $k, 2);
 if ($m === $method && preg_match('#^' . $p . '$#', $path, $mm)) { array_shift($mm); (new $ctl)->$act(...$mm); exit; }
}
http_response_code(404); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['error' => 'Route inconnue']);
