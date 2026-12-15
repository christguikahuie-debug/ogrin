<div class="card"><h2>Créer un compte</h2>
<?php if ($err): ?><p class="err"><?= e($err) ?></p><?php endif; ?>
<form method="post" action="<?= e(BASE) ?>/register">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<input type="text" name="pseudo" value="<?= e(!empty($me['is_guest']) ? $me['pseudo'] : '') ?>" placeholder="Pseudo (visible par les inconnus)" required>
<input type="email" name="email" placeholder="Email (jamais montré)" required>
<input type="password" name="password" placeholder="Mot de passe (8 caractères min.)" required>
<button>S’inscrire</button></form>
<p><a href="<?= e(BASE) ?>/login">J’ai déjà un compte</a></p></div>
