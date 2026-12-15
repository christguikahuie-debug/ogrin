<div id="home">
<p class="tag">🟢 <?= (int)$online ?> personnes en ligne</p>
<?php if (isset($_GET['fin'])): ?><p class="notice">Discussion terminée : les messages ont été effacés.</p><?php endif; ?>
<div class="scene">
<?php $faces = ['🧑🏿', '👩🏿', '👨🏿', '🧑🏾', '👩🏾', '👨🏾', '🧑🏽', '👩🏽']; $food = ['🍲', '🍗', '🥘'];
for ($t = 0; $t < 3; $t++): ?>
 <div class="tbl"><span class="food"><?= $food[$t] ?></span>
 <?php for ($k = 0; $k < 5; $k++): ?><b class="pp" style="--a:<?= $k * 72 + $t * 20 ?>deg"><i style="--d:<?= $k * 0.3 + $t * 0.5 ?>s"><?= $faces[($t * 3 + $k) % 8] ?></i></b><?php endfor; ?>
 </div>
<?php endfor; ?>
<?php foreach ([8, 24, 41, 58, 74, 90] as $i => $x): ?><span class="note" style="left:<?= $x ?>%;animation-delay:<?= $i * 0.9 ?>s"><?= $i % 2 ? '♪' : '♫' ?></span><?php endforeach; ?>
</div>
<div class="row center"><a class="btn big" href="<?= e(BASE) ?>/jeux">🎮 Jouer</a><a class="btn big" href="<?= e(BASE) ?>/kouman">🗣️ Kouman</a></div>
<div class="row center"><a class="btn sec" href="<?= e(BASE) ?>/ame-soeur">💘 Âme sœur</a><button class="sec" id="mus">🎵 Lancer la musique</button></div>
</div>
