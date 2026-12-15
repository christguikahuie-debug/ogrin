<div id="room" data-id="<?= (int)$rid ?>" data-me="<?= (int)$me['id'] ?>" data-slug="<?= e($slug) ?>">
<div class="card"><div class="row" style="justify-content:space-between"><b id="who">…</b>
 <span class="row"><button class="sec" id="next">⏭ Suivant</button><button class="sec" id="report">🚩</button><button class="sec" id="leave">Quitter</button></span></div>
 <div id="msgs"><div id="typing" class="b typing hide"><small id="tw"></small> <i class="dots"><u></u><u></u><u></u></i></div></div>
 <div class="row" id="stk"><?php foreach ($stickers as $s): ?><button class="sec" data-sticker="<?= e($s) ?>"><img src="<?= e(BASE) ?>/assets/stickers/<?= e($s) ?>" alt="sticker" width="36" height="36"></button><?php endforeach; ?></div>
 <div class="row"><input type="text" id="t" maxlength="500" placeholder="Écris ton message…"><button id="send">Envoyer</button></div>
 <div class="row"><button class="sec" id="mic">🎤 Vocal</button><button class="sec" id="ai">✨ Idée IA</button></div>
 <p id="sug"></p>
 <small>Les messages sont effacés à la fin de la discussion ou quand tu passes à quelqu’un d’autre.</small></div>
</div>
