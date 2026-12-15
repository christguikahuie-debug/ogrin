<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>O’GRIN — Le maquis des inconnus</title>
<meta name="csrf" content="<?= e($_SESSION['csrf']) ?>"><meta name="base" content="<?= e(BASE . '/') ?>">
<link rel="stylesheet" href="<?= e(BASE) ?>/assets/style.css?v=<?= (int)@filemtime(ROOT . '/public/assets/style.css') ?>">
</head>
<body data-avatars="<?= e(json_encode(Config::get('avatars'), JSON_UNESCAPED_UNICODE)) ?>">
<main>
<h1>O’GRIN 🎭</h1>
<?php if (!empty($me)): ?>
<p class="tag"><?= e(Config::get('avatars')[$me['avatar']] ?? '') ?> <?= e($me['pseudo']) ?> ·
 <?php if ($me['is_guest']): ?>Invité <a class="btn sec" href="<?= e(BASE) ?>/register">Créer un compte</a>
 <?php else: ?><?= $me['sub'] ? 'Abonné ✅' : 'Compte gratuit' ?>
 <form method="post" action="<?= e(BASE) ?>/logout" class="inline"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><button class="sec">Déconnexion</button></form>
 <?php endif; ?></p>
<?php endif; ?>
<?php if (!empty($me) && !in_array($page ?? '', ['home', 'room'], true)): ?><p class="tag"><a class="btn sec" href="<?= e(BASE) ?>/">🏠 Accueil</a></p><?php endif; ?>
<?= $content ?>
</main>
<script src="<?= e(BASE) ?>/assets/app.js?v=<?= (int)@filemtime(ROOT . '/public/assets/app.js') ?>" defer></script>
</body></html>
