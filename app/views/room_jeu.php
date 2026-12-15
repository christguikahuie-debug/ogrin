<div id="room" data-id="<?= (int)$rid ?>" data-me="<?= (int)$me['id'] ?>" data-slug="<?= e($slug) ?>">
<div class="card"><div class="row" style="justify-content:space-between"><b id="who">…</b>
 <span class="row"><button class="sec" id="next">⏭ Autre adversaire</button><button class="sec" id="leave">Quitter</button></span></div>
 <div class="row"><button data-game="truth_dare">🎲 Action/Vérité</button><button data-game="pass_match">💘 Pass ou Match</button><button data-game="riddle">❓ Devinette</button><button data-game="rps">✊ Pierre-Papier-Ciseaux</button></div>
 <div class="row"><button data-game="connect4">🔴 Puissance 4</button><button data-game="checkers">♛ Dames</button><button data-game="battleship">🚢 Bataille navale</button><button data-game="memory">🃏 Mémoire</button><button data-game="hangman">🔤 Pendu à deux</button><button data-game="guess">🔢 Plus ou moins</button><button data-game="quiz">🧠 Quiz duel</button></div>
 <div id="game" class="gamebox"><small>Choisis un jeu : ton adversaire le voit en direct.</small></div></div>
</div>
