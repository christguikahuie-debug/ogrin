<div class="card"><h2>Abonnement O’GRIN</h2>
<?php $why = ['capture' => 'Capture d’écran détectée : abonne-toi pour continuer.', 'voice' => 'Tu as atteint la limite de vocaux gratuits du jour.', 'avatar' => 'Cet avatar est réservé aux abonnés.', 'ai' => 'Limite d’aides IA gratuites atteinte.']; ?>
<?php if (isset($why[$reason])): ?><p class="err"><?= e($why[$reason]) ?></p><?php endif; ?>
<?php if (!empty($guest)): ?>
 <p>Pour t’abonner, crée d’abord un compte. Ton profil actuel (pseudo, avatar) est conservé.</p>
 <div class="row"><a class="btn" href="<?= e(BASE) ?>/register">Créer un compte</a><a class="btn sec" href="<?= e(BASE) ?>/login">J’ai déjà un compte</a></div>
<?php else: foreach ($plans as $k => $p): ?>
 <form method="post" action="<?= e(BASE) ?>/subscription/checkout" class="plan">
  <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="plan" value="<?= e($k) ?>">
  <b><?= (int)$p['amount'] ?> <?= e($cur) ?> / <?= e($p['label']) ?></b> <button>Choisir</button></form>
<?php endforeach; endif; ?>
<p><a href="<?= e(BASE) ?>/lobby">Retour</a></p></div>
