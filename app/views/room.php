<div id="room" data-id="<?= (int)$rid ?>" data-me="<?= (int)$me['id'] ?>">
<div class="card"><div class="row" style="justify-content:space-between"><b id="who">…</b><button class="sec" id="leave">Quitter</button></div>
 <div id="msgs"></div>
 <div class="row" id="stk"><?php foreach ($stickers as $s): ?><button class="sec" data-sticker="<?= e($s) ?>"><img src="<?= e(BASE) ?>/assets/stickers/<?= e($s) ?>" alt="sticker" width="36" height="36"></button><?php endforeach; ?></div>
 <div class="row"><input type="text" id="t" maxlength="500" placeholder="Écris ton message…"><button id="send">Envoyer</button></div>
 <div class="row"><button class="sec" id="mic">🎤 Vocal</button><button class="sec" id="ai">✨ Idée IA</button></div>
 <p id="sug"></p></div>
<div class="card"><b>Jeux</b>
 <div class="row"><button data-game="truth_dare">🎲 Action/Vérité</button><button data-game="pass_match">💘 Pass ou Match</button><button data-game="riddle">❓ Devinette</button><button data-game="rps">✊ Pierre-Papier-Ciseaux</button></div>
 <div id="game" class="gamebox"><small>Lance un jeu : tout le monde le voit en direct.</small></div></div>
</div>
