<div class="card"><h2>Connexion</h2>
<?php if ($err): ?><p class="err"><?= e($err) ?></p><?php endif; ?>
<form method="post" action="<?= e(BASE) ?>/login">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<input type="email" name="email" placeholder="Email" required>
<input type="password" name="password" placeholder="Mot de passe" required>
<button>Se connecter</button></form>
<p><a href="<?= e(BASE) ?>/register">Créer un compte</a></p></div>
