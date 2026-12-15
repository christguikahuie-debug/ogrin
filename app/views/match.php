<?php $titles = ['jeu' => '🎮 Jouer', 'kouman' => '🗣️ Kouman', 'ame' => '💘 Âme sœur']; ?>
<div id="lobby" data-kind="<?= e($kind) ?>">
<div class="card"><h2><?= $titles[$kind] ?></h2>
 <b>🟢 <span id="online"><?= (int)$online ?></span> personnes en ligne</b>
<?php if ($kind === 'kouman'): ?>
 <p>Choisis ta table :</p>
 <div class="row"><button data-mode="duel">🪑 Tête-à-tête</button><button data-mode="trio">🍻 Table à trois</button></div>
<?php elseif ($kind === 'jeu'): ?>
 <p>On te trouve un adversaire au hasard parmi les personnes présentes.</p>
 <div class="row"><button id="go">🎮 Trouver un adversaire</button></div>
<?php else: ?>
 <p>Discute avec une personne du <b>sexe opposé</b>. Section réservée aux adultes (18 ans et +).</p>
 <div class="row"><label><input type="radio" name="sex" value="homme" <?= ($me['sex'] ?? '') === 'homme' ? 'checked' : '' ?>> Je suis un homme</label>
 <label><input type="radio" name="sex" value="femme" <?= ($me['sex'] ?? '') === 'femme' ? 'checked' : '' ?>> Je suis une femme</label></div>
 <p><label><input type="checkbox" id="adult" <?= !empty($me['adult_ok']) ? 'checked' : '' ?>> J’ai 18 ans ou plus</label></p>
 <div class="row"><button id="go">💘 Trouver mon âme sœur</button></div>
<?php endif; ?>
 <div class="row"><button class="sec" id="cancel">Annuler</button></div>
 <p id="state"></p></div>
<div class="card hide" id="ia"><b>🤖 Personne de libre pour le moment</b><br><small>En attendant, joue avec l’IA. Dès qu’un utilisateur est trouvé, tu es relié à lui automatiquement.</small>
 <div id="iag" class="gamebox"></div></div>
<?php if ($kind === 'kouman'): ?>
<div class="card"><b>Inviter des amis</b><br><small>Le lien ne révèle ni ton nom ni ton profil.</small>
 <div class="row"><button id="invite">🔗 Créer mon lien</button></div><div class="row" id="links"></div></div>
<?php endif; ?>
</div>
