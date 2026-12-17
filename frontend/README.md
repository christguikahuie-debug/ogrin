# Frontend O’GRIN (site statique)
Aucune compilation : HTML + CSS + JavaScript. À déployer sur Vercel avec « Root Directory = frontend ».
- `config.js` : adresse de l'API (backend). **À modifier avant le déploiement.**
- `assets/app.js` : tout le code (appels API, discussion, jeux, abonnement…) ; `assets/style.css` : le style ; `assets/stickers/` : les stickers (leurs noms sont listés dans `backend/config/config.php`, clé `stickers`).
- Pages : `index.html` (accueil), `jeux.html`, `kouman.html`, `ame-soeur.html`, `room.html` (salon), `login.html`, `register.html`, `subscription.html`, `invite.html`.
- Test local : n'importe quel serveur statique, ou le dossier dans WAMP.
