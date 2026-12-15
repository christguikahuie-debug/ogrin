<div id="lobby">
<div class="card"><b>🟢 <span id="online"><?= (int)$online ?></span> personnes en ligne</b>
 <p>Choisis ta table :</p>
 <div class="row"><button data-mode="duel">🪑 Tête-à-tête</button><button data-mode="trio">🍻 Table à trois</button><button class="sec" id="cancel">Annuler</button></div>
 <p id="state"></p></div>
<div class="card"><b>Inviter des amis</b><br><small>Le lien ne révèle ni ton nom ni ton profil.</small>
 <div class="row"><button id="invite">🔗 Créer mon lien</button></div><div class="row" id="links"></div></div>
<div class="card"><b>Mon avatar</b> <small>(<?= (int)$free ?> gratuits, le reste en abonnement)</small>
 <div class="grid"><?php foreach ($avatars as $i => $a): ?>
  <div class="av<?= $i === (int)$me['avatar'] ? ' sel' : '' ?>" data-i="<?= $i ?>"><?= e($a) ?><?= ($i >= $free && !$me['sub']) ? '<span class="lock">🔒</span>' : '' ?></div>
 <?php endforeach; ?></div></div>
<div class="card row"><span><?= $voiceLeft === null ? 'Vocaux illimités' : 'Vocaux restants aujourd’hui : ' . (int)$voiceLeft ?></span>
 <a class="btn" href="<?= e(BASE) ?>/subscription">Abonnement</a></div>
</div>
