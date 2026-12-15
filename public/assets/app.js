'use strict';
const $ = s => document.querySelector(s);
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const csrf = $('meta[name=csrf]').content, base = $('meta[name=base]').content;
const AV = JSON.parse(document.body.dataset.avatars);

// Son d'envoi des messages (petit « pop » montant, généré par le navigateur : aucun fichier audio)
let actx = null;
function sendSound() {
  try {
    actx = actx || new (window.AudioContext || window.webkitAudioContext)(); actx.resume();
    const t = actx.currentTime, o = actx.createOscillator(), g = actx.createGain();
    o.type = 'sine'; o.frequency.setValueAtTime(520, t); o.frequency.exponentialRampToValueAtTime(980, t + 0.12);
    g.gain.setValueAtTime(0.18, t); g.gain.exponentialRampToValueAtTime(0.0001, t + 0.2);
    o.connect(g); g.connect(actx.destination); o.start(t); o.stop(t + 0.2);
  } catch (e) {}
}

async function api(path, o = {}) {
  const h = {'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf, 'Accept': 'application/json'};
  const init = {method: o.method || 'GET', headers: h};
  if (o.body) { h['Content-Type'] = 'application/json'; init.body = JSON.stringify(o.body); }
  if (o.form) init.body = o.form;
  const r = await fetch(base + path, init);
  const j = await r.json().catch(() => ({}));
  if (r.status === 401 && j.redirect) location = j.redirect;
  if (r.status === 402 && j.pay) location = j.pay;
  return j;
}

// ---------- Accueil : mélodie (Web Audio, démarre au premier toucher) ----------
if ($('#home')) {
  let ctx = null, timer = null, i = 0;
  const MEL = [392, 440, 523, 440, 392, 330, 392, 294, 330, 392, 440, 392, 330, 294, 262, 294]; // gamme pentatonique
  const tone = (f, t, len, type, vol) => {
    const o = ctx.createOscillator(), g = ctx.createGain();
    o.type = type; o.frequency.value = f; g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(0.0001, t + len);
    o.connect(g); g.connect(ctx.destination); o.start(t); o.stop(t + len);
  };
  const btn = $('#mus');
  const play = () => {
    ctx = ctx || new (window.AudioContext || window.webkitAudioContext)(); ctx.resume();
    timer = setInterval(() => {
      const t = ctx.currentTime, f = MEL[i % MEL.length];
      tone(f, t, 0.4, 'triangle', 0.13);
      if (i % 4 === 0) tone(f / 2, t, 1.1, 'sine', 0.1);
      i++;
    }, 340);
    btn.textContent = '🔇 Couper la musique';
  };
  const stop = () => { clearInterval(timer); timer = null; btn.textContent = '🎵 Lancer la musique'; };
  btn.onclick = () => timer ? stop() : play();
  document.addEventListener('pointerdown', e => { if (!timer && !e.target.closest('#mus') && !e.target.closest('a')) play(); }, {once: true});
}

// ---------- Pages de recherche (Jouer / Kouman / Âme sœur) ----------
const L = $('#lobby');
if (L) {
  const kind = L.dataset.kind, state = $('#state'), A = $('#ia');
  let qs = 0; // début de l'attente
  if (location.search.includes('seul=1')) state.textContent = 'Ton interlocuteur est parti. On t’en trouve un autre… 🔍';
  const join = async (mode, extra = {}) => {
    const d = await api('lobby/join', {method: 'POST', body: {kind, mode, priority: location.search.includes('seul=1'), ...extra}});
    if (d.error) { alert(d.error); return; }
    state.textContent = 'Recherche en cours… 🔍';
  };
  document.querySelectorAll('[data-mode]').forEach(b => b.onclick = () => join(b.dataset.mode));
  const go = $('#go');
  if (go) go.onclick = () => {
    if (kind === 'ame') {
      const sx = document.querySelector('input[name=sex]:checked');
      join('duel', {sex: sx ? sx.value : '', adult: $('#adult').checked});
    } else join('duel');
  };
  $('#cancel').onclick = async () => { await api('lobby/cancel', {method: 'POST'}); state.textContent = ''; qs = 0; A.classList.add('hide'); };
  // ----- Jeux contre l'IA intégrée (aucun appel serveur : l'IA est un joueur automatique). 12 manches par partie.
  const N = 12, box = $('#iag'), pick = a => a[Math.floor(Math.random() * a.length)];
  const deal = (a, n) => a.map(x => [Math.random(), x]).sort((p, q) => p[0] - q[0]).slice(0, n).map(p => p[1]);
  const nz = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  const HAND = {rock: '✊', paper: '✋', scissors: '✌️'}, KEYS = ['rock', 'paper', 'scissors'];
  const RID = [
    ['Plus je sèche, plus je mouille. Que suis-je ?', 'serviette'],
    ['Je suis plein de trous mais je retiens l’eau. Que suis-je ?', 'eponge'],
    ['Plus tu en prends, plus tu en laisses derrière toi. Que suis-je ?', 'pas'],
    ['Qu’est-ce qui monte et descend sans bouger ?', 'escalier'],
    ['J’ai des dents mais je ne mords pas. Que suis-je ?', 'peigne'],
    ['Je vole sans ailes et je pleure sans yeux. Que suis-je ?', 'nuage'],
    ['J’ai des touches mais je n’ouvre aucune porte. Que suis-je ?', 'piano|clavier'],
    ['J’ai un cou mais pas de tête. Que suis-je ?', 'bouteille'],
    ['J’ai des aiguilles mais je ne pique pas. Que suis-je ?', 'horloge|montre|pendule|reveil'],
    ['Plus il y en a, moins on voit. Que suis-je ?', 'obscurite|noir|nuit'],
    ['Je suis toujours devant toi mais tu ne peux jamais me voir. Que suis-je ?', 'futur|avenir'],
    ['Qu’est-ce qui t’appartient mais que les autres utilisent plus que toi ?', 'prenom|nom'],
    ['J’ai une bouche mais je ne mange pas, un lit mais je ne dors pas. Que suis-je ?', 'riviere|fleuve'],
    ['Qu’est-ce qui se brise dès qu’on le prononce ?', 'silence'],
    ['Je grandis quand on me nourrit et je meurs quand on me donne à boire. Que suis-je ?', 'feu'],
    ['Le matin à quatre pattes, le midi à deux, le soir à trois. Qui est-ce ?', 'homme|humain|etre humain'],
    ['J’ai un œil mais je ne vois pas. Que suis-je ?', 'aiguille'],
    ['Plus on me lave, plus je deviens sale. Que suis-je ?', 'tableau|ardoise'],
    ['Noir quand tu m’achètes, rouge quand tu m’utilises, gris quand tu me jettes. Que suis-je ?', 'charbon|braise'],
    ['Qu’est-ce qui tombe sans jamais se relever ?', 'pluie|nuit'],
    ['J’ai des villes sans maisons, des forêts sans arbres et de l’eau sans poissons. Que suis-je ?', 'carte'],
    ['J’ai des feuilles mais je ne suis pas un arbre. Que suis-je ?', 'livre|cahier'],
    ['Je brille la nuit, je change de forme chaque mois et je ne suis pas une lampe. Que suis-je ?', 'lune'],
    ['Plus léger qu’une plume, pourtant même le plus fort ne peut me retenir longtemps. Que suis-je ?', 'souffle|respiration|haleine']];
  const PMI = ['Attiéké avec pizza', 'Se lever à 5h tous les matins', 'Voyager seul(e)', 'Chanter en public', 'Un maquis sans musique', 'Une série toute la nuit', 'Dormir à la belle étoile', 'Cuisiner pour 20 personnes', 'Danser le zouglou', 'Un plat très pimenté', 'Marcher sous la pluie', 'Un week-end sans téléphone', 'Apprendre une nouvelle langue', 'Un match de foot au stade', 'Garba tous les jours', 'Une baignade à Assinie', 'Une soirée calme à la maison', 'Parler devant 100 personnes', 'Un film d’horreur', 'Un voyage surprise', 'Le chocolat noir', 'Une balade en forêt', 'Faire du sport à l’aube', 'Cuisiner avec des amis'];
  const ACT = ['Fais 10 pompes et décris-les', 'Parle comme un chef de maquis pendant 1 minute', 'Imite ton animal préféré', 'Envoie un message vocal en chantant'], VER = ['Quel est ton plus gros fou rire ?', 'Le dernier petit mensonge que tu as dit ?', 'Ton plat préféré de maman ?', 'Ta pire honte devant la classe ?'];
  let sc = {me: 0, ia: 0, n: 0}, cur = null, rdeck = [], rN = 0, rS = 0, pdeck = [], pmI = 0, pmM = 0;
  const back = '<button class="sec" data-ia="menu">Changer de jeu</button>';
  const show = h => { box.innerHTML = h + '<p id="iar"></p>'; };
  const say = t => { $('#iar').textContent = t; };
  function aiMenu() { show('<div class="row"><button data-ia="rps">✊ Pierre-Papier-Ciseaux</button><button data-ia="riddle">❓ Devinette</button><button data-ia="pm">💘 Pass ou Match</button><button data-ia="td">🎲 Action/Vérité</button></div><small>12 manches par partie</small>'); }
  function aiRps() { show(`<b>Pierre-Papier-Ciseaux</b> <small>manche ${sc.n + 1}/${N} · Toi ${sc.me} – ${sc.ia} IA 🤖</small><div class="row">${KEYS.map(k => `<button data-h="${k}">${HAND[k]}</button>`).join('')}${back}</div>`); }
  function aiRiddle() {
    if (rN >= rdeck.length) { show(`<b>🏁 Score : ${rS}/${rdeck.length}</b><div class="row"><button data-ia="riddle">Rejouer</button>${back}</div>`); return; }
    cur = rdeck[rN];
    show(`<b>❓ ${rN + 1}/${rdeck.length} — ${esc(cur[0])}</b><div class="row"><input type="text" id="ria" maxlength="40" placeholder="Ta réponse"><button data-ok>OK</button><button class="sec" data-skip>⏭ Passer</button>${back}</div>`);
  }
  function aiPm() {
    if (pmI >= pdeck.length) { show(`<b>💘 ${pmM} match(s) sur ${pdeck.length} avec l’IA</b><div class="row"><button data-ia="pm">Rejouer</button>${back}</div>`); return; }
    show(`<b>${esc(pdeck[pmI])} ?</b> <small>(${pmI + 1}/${pdeck.length})</small><div class="row"><button class="sec" data-v="pass">❌ Pass</button><button data-v="match">💘 Match</button>${back}</div>`);
  }
  function aiTd(kindTd) {
    if (!kindTd) { show(`<b>Action ou Vérité ?</b><div class="row"><button data-td="dare">💪 Action</button><button data-td="truth">🗣️ Vérité</button>${back}</div>`); return; }
    show(`${kindTd === 'dare' ? '💪' : '🗣️'} <b>${esc(pick(kindTd === 'dare' ? ACT : VER))}</b><div class="row"><button data-ia="td">✅ Fait, suivant</button>${back}</div>`);
  }
  A.onclick = e => {
    const b = e.target.closest('button'); if (!b) return;
    if (b.dataset.ia === 'menu') aiMenu();
    else if (b.dataset.ia === 'rps') { sc = {me: 0, ia: 0, n: 0}; aiRps(); }
    else if (b.dataset.ia === 'riddle') { rdeck = deal(RID, N); rN = 0; rS = 0; aiRiddle(); }
    else if (b.dataset.ia === 'pm') { pdeck = deal(PMI, N); pmI = 0; pmM = 0; aiPm(); }
    else if (b.dataset.ia === 'td') aiTd();
    else if (b.dataset.td) aiTd(b.dataset.td);
    else if (b.dataset.h) {
      const h = b.dataset.h, ia = pick(KEYS), r = (KEYS.indexOf(h) - KEYS.indexOf(ia) + 3) % 3;
      if (r === 1) sc.me++; else if (r === 2) sc.ia++; sc.n++;
      const msg = `${HAND[h]} contre ${HAND[ia]} 🤖 → ` + (r === 0 ? 'égalité' : r === 1 ? 'tu gagnes !' : 'l’IA gagne');
      if (sc.n >= N) show(`<b>Fin des ${N} manches : toi ${sc.me} – ${sc.ia} IA 🤖 → ${sc.me === sc.ia ? 'égalité' : sc.me > sc.ia ? 'tu gagnes ! 🏆' : 'l’IA gagne'}</b><div class="row"><button data-ia="rps">Rejouer</button>${back}</div>`);
      else aiRps();
      say(msg);
    } else if (b.dataset.ok !== undefined) {
      const v = nz($('#ria').value); if (!v) return;
      if (cur[1].split('|').some(x => v.includes(nz(x)))) { rS++; rN++; say('🎉 Bravo ! C’était : ' + cur[1].split('|')[0]); setTimeout(aiRiddle, 1500); } else say('❌ Raté, réessaie ou passe !');
    } else if (b.dataset.skip !== undefined) {
      say('➡️ C’était : ' + cur[1].split('|')[0]); rN++; setTimeout(aiRiddle, 1500);
    } else if (b.dataset.v) {
      const ia = pick(['pass', 'match']), ok = ia === 'match' && b.dataset.v === 'match';
      if (ok) pmM++; pmI++; aiPm();
      say(ok ? '💘 Match avec l’IA !' : `L’IA a choisi ${ia === 'match' ? 'Match' : 'Pass'} : pas de match`);
    }
  };

  const status = async () => {
    const d = await api('lobby/status');
    if (d.room) { location = base + 'room/' + d.room; return; }
    if (d.online !== undefined) $('#online').textContent = d.online;
    if (d.queued) { // plus de 10 s sans personne de libre : on propose un jeu avec l'IA
      if (!qs) qs = Date.now();
      if (Date.now() - qs > 10000 && A.classList.contains('hide')) { A.classList.remove('hide'); aiMenu(); }
    } else { qs = 0; A.classList.add('hide'); if (state.textContent.startsWith('Recherche')) state.textContent = ''; }
  };
  const loopStatus = async () => { await status(); setTimeout(loopStatus, document.hidden ? 6000 : 2500); }; loopStatus();
  if (location.search.includes('auto=1')) setTimeout(() => (go || document.querySelector('[data-mode=duel]')).click(), 300);

  const inv = $('#invite');
  if (inv) inv.onclick = async () => {
    const d = await api('invite/create', {method: 'POST'}); if (!d.url) return;
    const t = encodeURIComponent('Viens discuter avec moi sur O’GRIN 🎭 '), u = encodeURIComponent(d.url), box = $('#links'); box.innerHTML = '';
    const link = (label, href) => { const a = document.createElement('a'); a.className = 'btn'; a.textContent = label; a.href = href; a.target = '_blank'; a.rel = 'noopener'; box.append(a); };
    link('WhatsApp', 'https://wa.me/?text=' + t + u);
    link('Telegram', 'https://t.me/share/url?url=' + u + '&text=' + t);
    const other = document.createElement('button'); other.className = 'sec'; other.textContent = 'Instagram / autre (copier)';
    other.onclick = () => navigator.share ? navigator.share({title: 'O’GRIN', url: d.url}).catch(() => {}) : navigator.clipboard.writeText(d.url).then(() => other.textContent = 'Lien copié ✅');
    box.append(other);
  };
}

// ---------- Salon : discussion (Kouman / Âme sœur) ou jeux ----------
const R = $('#room');
if (R) {
  const rid = R.dataset.id, myId = +R.dataset.me, slug = R.dataset.slug, box = $('#msgs'), G = $('#game'), T = $('#typing');
  let leaving = false, last = 0, busy = false, gameSig = '', gid = 0, members = [], lastTyping = 0;
  const nm = id => (members.find(m => m.id == id) || {pseudo: '?'}).pseudo;
  const bye = () => { location = base + '?fin=1'; };
  const pend = [];
  const tmpBubble = v => { const d = document.createElement('div'); d.className = 'b me pending'; d.dataset.b = v; d.append(v); box.insertBefore(d, T); box.scrollTop = box.scrollHeight; pend.push(d); return d; };

  function addMsg(m) {
    const d = document.createElement('div'); d.className = 'b' + (+m.user_id === myId ? ' me' : '');
    const w = document.createElement('small'); w.textContent = AV[m.avatar] + ' ' + m.pseudo; d.append(w, document.createElement('br'));
    if (m.type === 'text') d.append(m.body);
    else if (m.type === 'sticker') { const i = new Image(); i.className = 'st'; i.alt = 'sticker'; i.src = base + 'assets/stickers/' + encodeURIComponent(m.body); d.append(i); }
    else { const a = document.createElement('audio'); a.controls = true; a.src = base + 'audio/' + m.id; d.append(a); }
    box.insertBefore(d, T); box.scrollTop = box.scrollHeight;
  }
  async function tick() {
    if (busy) return; busy = true;
    try {
      const d = await api(`room/${rid}/poll?after=${last}`);
      if (d.closed) { if (!leaving) location = base + slug + '?auto=1&seul=1'; return; } // l'autre est parti : on cherche quelqu'un d'autre
      members = d.members;
      $('#who').textContent = members.filter(m => m.id !== myId).map(m => AV[m.avatar] + ' ' + m.pseudo).join(' & ') || '…';
      if (box) {
        for (const m of d.messages) {
          last = Math.max(last, +m.id);
          if (+m.user_id === myId && m.type === 'text' && pend.length && pend[0].dataset.b === m.body) pend.shift().remove(); // remplace l'aperçu instantané
          addMsg(m);
        }
        if (d.messages.length) lastActive = Date.now();
        const ty = members.filter(m => m.id !== myId && +m.typing); // « est en train d'écrire » + points qui bougent
        T.classList.toggle('hide', !ty.length);
        $('#tw').textContent = ty.map(m => m.pseudo).join(', ') + ' écrit…';
        if (ty.length) { lastActive = Date.now(); box.scrollTop = box.scrollHeight; }
      }
      if (G) renderGame(d.game);
    } finally { busy = false; }
  }
  // Interrogation adaptative : rapide quand ça bouge, lente au repos, très lente si l'onglet est caché
  let lastActive = Date.now();
  const loop = async () => { await tick(); setTimeout(loop, document.hidden ? 5000 : Date.now() - lastActive > 20000 ? 2500 : 1000); };
  loop();
  document.addEventListener('visibilitychange', () => { if (!document.hidden) tick(); });
  ['pointerdown', 'keydown'].forEach(ev => addEventListener(ev, () => { lastActive = Date.now(); }));

  $('#leave').onclick = async () => { leaving = true; await api(`room/${rid}/leave`, {method: 'POST'}); bye(); };
  $('#next').onclick = async () => { leaving = true; await api(`room/${rid}/leave`, {method: 'POST'}); location = base + slug + '?auto=1'; };

  if (box) {
    const send = async (type, body, tmp) => { sendSound(); const d = await api(`room/${rid}/send`, {method: 'POST', body: {type, body}}); if (d.error) { alert(d.error); if (tmp) { pend.splice(pend.indexOf(tmp), 1); tmp.remove(); } } tick(); };
    const inp = $('#t');
    inp.addEventListener('input', () => { if (Date.now() - lastTyping > 2500) { lastTyping = Date.now(); api(`room/${rid}/typing`, {method: 'POST'}); } });
    $('#send').onclick = () => { const v = inp.value.trim(); if (v) { send('text', v, tmpBubble(v)); inp.value = ''; lastTyping = 0; } };
    inp.onkeydown = e => { if (e.key === 'Enter') $('#send').click(); };
    document.querySelectorAll('[data-sticker]').forEach(b => b.onclick = () => send('sticker', b.dataset.sticker));
    $('#ai').onclick = async () => { $('#sug').textContent = '…'; const d = await api(`room/${rid}/ai`, {method: 'POST'}); $('#sug').textContent = d.text || d.error || ''; };
    const rp = $('#report');
    if (rp) rp.onclick = async () => { if (confirm('Signaler cet interlocuteur et terminer la discussion ?')) { leaving = true; await api(`room/${rid}/report`, {method: 'POST'}); bye(); } };

    let rec = null;
    $('#mic').onclick = async () => {
      if (rec) { rec.stop(); return; }
      try {
        const s = await navigator.mediaDevices.getUserMedia({audio: true}), chunks = [];
        rec = new MediaRecorder(s); $('#mic').textContent = '⏹ Envoyer';
        rec.ondataavailable = e => chunks.push(e.data);
        rec.onstop = async () => {
          s.getTracks().forEach(t => t.stop()); $('#mic').textContent = '🎤 Vocal';
          const blob = new Blob(chunks, {type: rec.mimeType}); rec = null;
          const f = new FormData(); f.append('audio', blob, 'v.' + (blob.type.includes('mp4') ? 'm4a' : blob.type.includes('ogg') ? 'ogg' : 'webm'));
          const d = await api(`room/${rid}/voice`, {method: 'POST', form: f}); if (d.error) alert(d.error); else sendSound(); tick();
        };
        rec.start(); setTimeout(() => rec && rec.state === 'recording' && rec.stop(), 60000);
      } catch (e) { alert('Micro refusé ou indisponible'); }
    };
  }

  // ----- Jeux
  if (G) {
    document.querySelectorAll('[data-game]').forEach(b => b.onclick = async () => { const d = await api(`room/${rid}/game/start`, {method: 'POST', body: {type: b.dataset.game}}); if (d.error) alert(d.error); gameSig = ''; ckSel = null; tick(); });
    const mv = async m => { const d = await api(`room/${rid}/game/move`, {method: 'POST', body: {game_id: gid, ...m}}); if (d.error) alert(d.error); tick(); };
    G.onclick = e => {
      const b = e.target.closest('button'); if (!b) return;
      if (b.dataset.m) mv(JSON.parse(b.dataset.m));
      if (b.dataset.skip !== undefined) mv({skip: true});
      if (b.dataset.hword !== undefined) { const i = $('#hw'); if (i && i.value.trim()) mv({word: i.value}); }
      if (b.dataset.gnum !== undefined) { const i = $('#gn'); if (i && i.value.trim()) mv({n: +i.value}); }
      if (b.dataset.rematch) api(`room/${rid}/game/start`, {method: 'POST', body: {type: b.dataset.rematch}}).then(() => { gameSig = ''; ckSel = null; tick(); });
      if (b.dataset.sq !== undefined) { // dames : choisir un pion puis sa destination
        const sq = +b.dataset.sq, L = (lastG && lastG.state.legal) || [];
        if (ckSel !== null && L.some(x => x[0] === ckSel && x[1] === sq)) { const f = ckSel; ckSel = null; mv({from: f, to: sq}); }
        else { ckSel = L.some(x => x[0] === sq) ? sq : null; gameSig = ''; renderGame(lastG); }
      }
      if (b.dataset.riddle !== undefined) { const i = $('#ra'); if (i && i.value.trim()) mv({answer: i.value}); }
    };
    const btn = (label, m) => `<button data-m='${esc(JSON.stringify(m))}'>${label}</button>`;
    const scores = s => Object.entries(s).map(([u, n]) => `${esc(nm(u))} : ${n}`).join(' · ');
    const RPS = {rock: '✊', paper: '✋', scissors: '✌️'};
    let lastG = null, ckSel = null;
    const turnTxt = s => s.players[s.turn] === myId ? '👉 À toi de jouer' : `⏳ Tour de ${esc(nm(s.players[s.turn]))}`;
    const endTxt = (s, type) => (s.winner === 0 ? '🤝 Égalité' : `🏆 ${esc(nm(s.winner))} gagne !`) + ` <button data-rematch="${type}">🔁 Revanche</button>`;
    const cellBtn = (label, m, cls = '', dis = false) => `<button class="${cls}"${dis ? ' disabled' : ''}${m ? ` data-m='${esc(JSON.stringify(m))}'` : ''}>${label}</button>`;
    const TWO = {
      connect4: (s, fin) => {
        const mine = !fin && s.players[s.turn] === myId;
        let h = `<b>Puissance 4</b> <small>🔴 ${esc(nm(s.players[0]))} · 🟡 ${esc(nm(s.players[1]))}</small><br>${fin ? endTxt(s, 'connect4') : turnTxt(s)}<div class="bd c4" style="grid-template-columns:repeat(7,1fr)">`;
        for (let r = 0; r < 6; r++) for (let c = 0; c < 7; c++) { const v = s.board[r * 7 + c]; h += cellBtn(v === 1 ? '🔴' : v === 2 ? '🟡' : '⚪', mine ? {col: c} : null, '', !mine); }
        return h + '</div>';
      },
      hangman: (s, fin) => {
        const setter = s.players[0] === myId, STG = ['😀', '🙂', '😐', '😕', '😟', '😨', '😱', '💀'];
        let h = `<b>Pendu à deux</b> <small>${esc(nm(s.players[0]))} choisit le mot, ${esc(nm(s.players[1]))} le devine</small><br>`;
        if (s.phase === 'set') return h + (setter ? '<div class="row"><input type="text" id="hw" maxlength="15" placeholder="Ton mot secret (3 à 15 lettres)"><button data-hword>Valider</button></div>' : `⏳ ${esc(nm(s.players[0]))} choisit un mot…`);
        h += `<div class="word">${s.shown.map(x => x || '_').join(' ')}</div>${STG[Math.min(s.errors, 7)]} Erreurs : ${s.errors}/${s.max}<br>`;
        if (fin) return h + `Le mot était <b>${esc(s.word)}</b><br>` + endTxt(s, 'hangman');
        if (setter) return h + `<small>Ton mot : ${esc(s.word)} · lettres jouées : ${esc(s.guessed.join(' ')) || '—'}</small>`;
        return h + 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('').map(l => cellBtn(l, {letter: l}, 'key', s.guessed.includes(l))).join('');
      },
      guess: (s, fin) => {
        let h = `<b>Plus ou moins</b> <small>Trouve le nombre secret entre 1 et 100</small><br>${fin ? endTxt(s, 'guess') + ` (c’était ${s.secret})` : turnTxt(s)}<br>`;
        if (!fin && s.players[s.turn] === myId) h += '<div class="row"><input type="text" id="gn" maxlength="3" inputmode="numeric" placeholder="Ton nombre"><button data-gnum>OK</button></div>';
        return h + s.history.map(x => `${esc(nm(x.uid))} : ${x.n} → ${x.hint === 'plus' ? '⬆️ plus grand' : x.hint === 'moins' ? '⬇️ plus petit' : '🎯 trouvé !'}`).join('<br>');
      },
      memory: (s, fin) => {
        const mine = !fin && s.players[s.turn] === myId;
        let h = `<b>Mémoire</b> <small>${s.players.map(u => esc(nm(u)) + ' : ' + s.scores[u]).join(' · ')}</small><br>${fin ? endTxt(s, 'memory') : turnTxt(s)}<div class="bd" style="grid-template-columns:repeat(6,1fr)">`;
        s.cards.forEach((c, i) => { h += cellBtn(c || '❓', mine && !c ? {i} : null, '', !(mine && !c)); });
        return h + '</div>';
      },
      battleship: (s, fin) => {
        const mine = !fin && s.players[s.turn] === myId, own = new Set(s.mine), sunk = new Set(s.sunk), opp = new Set(s.oppShips || []);
        const grid = fn => { let x = '<div class="bd" style="grid-template-columns:repeat(8,1fr)">'; for (let i = 0; i < 64; i++) x += fn(i); return x + '</div>'; };
        let h = `<b>Bataille navale</b> <small>Touché = tu rejoues · bateaux adverses restants : ${s.oppLeft} · les tiens : ${s.myLeft}</small><br>${fin ? endTxt(s, 'battleship') : turnTxt(s)}<br><small>🎯 Zone de tir</small>`;
        h += grid(i => { const v = s.shots[i], ok = mine && v === undefined; return cellBtn(sunk.has(i) ? '🔥' : v === 1 ? '💥' : v === 0 ? '⚪' : opp.has(i) ? '🚢' : '🌊', ok ? {cell: i} : null, '', !ok); });
        h += '<small>🚢 Ma flotte</small>' + grid(i => { const v = s.incoming[i]; return cellBtn(v === 1 ? '💥' : v === 0 ? '⚪' : own.has(i) ? '🚢' : '🌊', null, '', true); });
        return h;
      },
      quiz: (s, fin) => {
        let h = `<b>Quiz duel</b> <small>${s.players.map(u => esc(nm(u)) + ' : ' + s.scores[u]).join(' · ')}</small><br>`;
        if (s.last) h += `<small>${s.last.winner ? '✅ ' + esc(nm(s.last.winner)) + ' a trouvé' : '❌ Personne n’a trouvé'} : ${esc(s.last.a)}</small><br>`;
        if (fin) return h + endTxt(s, 'quiz');
        h += `<b>${Math.min(s.idx + 1, s.total)}/${s.total} — ${esc(s.question)}</b><br>`;
        if (s.locked.includes(myId)) return h + '<small>❌ Mauvaise réponse… attends l’adversaire</small>';
        if (s.locked.length) h += '<small>⚠️ L’adversaire s’est trompé : à toi !</small>';
        return h + s.options.map((o, i) => `<button class="opt" data-m='${esc(JSON.stringify({choice: i}))}'>${esc(o)}</button>`).join('');
      },
      checkers: (s, fin) => {
        const mineTurn = !fin && s.players[s.turn] === myId, legal = s.legal || [];
        const froms = new Set(legal.map(x => x[0])), tos = new Set(legal.filter(x => x[0] === ckSel).map(x => x[1]));
        let h = `<b>Dames</b> <small><span style="color:#e11d48">● ${esc(nm(s.players[0]))}</span> · <span style="color:#111">● ${esc(nm(s.players[1]))}</span> · prise obligatoire</small><br>${fin ? endTxt(s, 'checkers') : turnTxt(s)}${s.chain != null && mineTurn ? ' — continue ta prise !' : ''}<div class="bd dm" style="grid-template-columns:repeat(8,1fr)">`;
        for (let i = 0; i < 64; i++) {
          const dark = (Math.floor(i / 8) + i % 8) % 2 === 1, v = s.board[i];
          const lab = v === 0 ? '' : `<span style="color:${v > 2 ? '#111' : '#e11d48'};font-size:1.5rem">${v === 2 || v === 4 ? '♛' : '●'}</span>`;
          const cls = (dark ? 'dk' : 'lt') + (ckSel === i ? ' sel' : '') + (tos.has(i) ? ' hl' : '') + (mineTurn && ckSel === null && froms.has(i) ? ' hl' : '');
          h += `<button class="${cls}"${dark && mineTurn ? ` data-sq="${i}"` : ' disabled'}>${lab}</button>`;
        }
        return h + '</div>';
      }
    };
    var renderGame = function (g) {
      const sig = JSON.stringify(g); if (sig === gameSig) return; gameSig = sig; lastActive = Date.now();
      if (!g) { G.innerHTML = '<small>Choisis un jeu : ton adversaire le voit en direct.</small>'; return; }
      gid = g.id; lastG = g; const s = g.state, fin = g.status === 'finished'; let h = '';
      if (g.type === 'rps') {
        h = `<b>Pierre-Papier-Ciseaux</b> <small>(manche ${Math.min(s.round, s.total)}/${s.total})</small><br>${scores(s.scores)}<br>`;
        if (s.last) h += 'Dernier tour : ' + Object.entries(s.last.moves).map(([u, c]) => `${esc(nm(u))} ${RPS[c]}`).join(' · ') + (s.last.winners.length ? ' → ' + s.last.winners.map(nm).map(esc).join(', ') + ' gagne' : ' → égalité') + '<br>';
        if (fin) { const mx = Math.max(...Object.values(s.scores)), w = Object.keys(s.scores).filter(u => s.scores[u] === mx); h += `🏆 Fin des ${s.total} manches : ` + (w.length > 1 ? 'égalité' : esc(nm(w[0])) + ' gagne'); }
        else h += s.pending[myId] ? '<small>En attente de l’adversaire…</small>' : Object.keys(RPS).map(c => btn(RPS[c], {choice: c})).join(' ');
      } else if (g.type === 'pass_match') {
        if (fin) h = `<b>💘 ${s.matches} match(s) sur ${s.history.length}</b><br>` + s.history.map(x => (x.match ? '💘 ' : '❌ ') + esc(x.item)).join('<br>');
        else h = `<b>${esc(s.items[s.idx])} ?</b> <small>(${s.idx + 1}/${s.items.length})</small><br>` + (s.pending[myId] ? '<small>En attente de l’adversaire…</small>' : btn('❌ Pass', {vote: 'pass'}) + ' ' + btn('💘 Match', {vote: 'match'}));
      } else if (g.type === 'riddle') {
        h = `<b>Devinette ${Math.min(s.idx + 1, s.total)}/${s.total}</b> — ${scores(s.scores)}<br>`;
        if (fin) h += '🏁 Terminé !'; else h += `❓ ${esc(s.question)}<br><div class="row"><input type="text" id="ra" maxlength="40" placeholder="Ta réponse"><button data-riddle>OK</button><button class="sec" data-skip>⏭ Passer</button></div>`;
        h += '<br>' + s.feed.map(f => `${f.ok ? '✅' : '❌'} ${esc(nm(f.uid))} : ${esc(f.text)}`).join('<br>');
      } else if (g.type === 'truth_dare') {
        h = '<b>Action ou Vérité</b><br>';
        const mine = s.current === myId;
        if (fin) h += 'Partie arrêtée.';
        else if (s.phase === 'choose') h += mine ? 'À toi ! ' + btn('💪 Action', {action: 'choose', value: 'dare'}) + ' ' + btn('🗣️ Vérité', {action: 'choose', value: 'truth'}) : `Au tour de ${esc(nm(s.current))}…`;
        else h += `${s.kind === 'dare' ? '💪' : '🗣️'} <b>${esc(s.prompt)}</b><br>` + (mine ? btn('✅ Fait', {action: 'done'}) : `<small>${esc(nm(s.current))} répond…</small>`);
        if (!fin) h += '<br>' + btn('Arrêter', {action: 'stop'});
      }
      if (TWO[g.type]) h = TWO[g.type](s, fin);
      G.innerHTML = h;
    };
  }

  // ----- Anti-capture (dissuasion côté navigateur : un site web ne peut pas bloquer physiquement une capture)
  const capture = async () => { try { navigator.clipboard.writeText(''); } catch (e) {} const d = await api('security/capture', {method: 'POST'}); if (d.redirect) location = d.redirect; };
  addEventListener('keydown', e => {
    if (e.key === 'PrintScreen' || (e.metaKey && e.shiftKey && /^[345s]$/i.test(e.key)) || (e.ctrlKey && /^[ps]$/i.test(e.key))) { e.preventDefault(); capture(); }
  });
  document.addEventListener('contextmenu', e => e.preventDefault());
  document.addEventListener('visibilitychange', () => document.body.classList.toggle('blur', document.hidden));
  addEventListener('blur', () => document.body.classList.add('blur'));
  addEventListener('focus', () => document.body.classList.remove('blur'));
}
