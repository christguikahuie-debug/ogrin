# O’GRIN — frontend et backend séparés

```
ogrin/
├── backend/     API PHP (MVC) + MySQL  → Render (Docker)
├── frontend/    site statique HTML/CSS/JS → Vercel
└── render.yaml  déploiement automatique du backend
```

Le **frontend** ne contient aucun PHP : seulement des pages HTML, `assets/app.js` et `assets/style.css`.
Il parle au **backend** par des appels JSON (`fetch`) avec un jeton de connexion signé (en-tête `Authorization: Bearer …`), stocké dans le navigateur.
Le backend n'affiche plus de pages : il ne renvoie que du JSON. Toutes les fonctionnalités sont conservées : invités, comptes, appariement, invitations, Kouman, Jouer (11 jeux), Âme sœur, vocaux, stickers, IA, abonnements, anti-capture.

## Déployer (dans cet ordre)
1. **Base** : TiDB Cloud (déjà fait) — importer `backend/database/schema.sql`.
2. **GitHub** : pousser tout le dossier (sans clé secrète dans les fichiers).
3. **Render** : New + > Blueprint > ton dépôt > Apply. Remplir `FRONTEND_URL` (mets provisoirement `https://ogrin.vercel.app`), `DB_HOST`, `DB_USER`, `DB_PASS`, `OPENAI_API_KEY`. Noter l'adresse de l'API (`https://ogrin-api.onrender.com` ou proche).
4. **frontend/config.js** : remplacer `https://REMPLACE-MOI.onrender.com` par l'adresse de l'API, puis `git push`.
5. **Vercel** : Add New > Project > ton dépôt > **Root Directory : `frontend`** > Framework : Other (aucune commande de build) > Deploy. Noter l'adresse du site.
6. Si l'adresse Vercel diffère de celle mise en 3, corriger `FRONTEND_URL` dans Render (Environment) : c'est elle qui autorise le site à appeler l'API (CORS) et qui sert aux liens d'invitation.

## Tester en local (WAMP)
- Dossier du projet dans `C:\wamp64\www\ogrin\`. Backend : copier `backend/config/.env.example` en `backend/config/.env` et remplir.
- Site : http://localhost/ogrin/frontend/index.html (`config.js` appelle automatiquement `http://localhost/ogrin/backend/public` quand l'adresse est localhost).
- Activer `mod_rewrite` d'Apache.

## Limites à connaître
- Offre gratuite de Render : l'API s'endort (premier chargement lent : le site affiche « le serveur se réveille ») et perd les fichiers du disque (vocaux en cours) à chaque redémarrage. Les connexions, elles, survivent (jeton signé).
- Offre gratuite de Vercel : réservée à un usage personnel non commercial ; O'GRIN vend des abonnements, vérifie les conditions avant d'ouvrir au public.
- Un jeton de connexion ne peut pas être révoqué avant son expiration (30 jours) ; limite les tentatives de connexion et modère les signalements avant une mise en ligne publique.
