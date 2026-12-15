# O’GRIN — discussion entre inconnus (PHP 8.1+ / MySQL, architecture MVC)

## Installation
1. Crée la base : `mysql -u root -p < database/schema.sql` (base déjà créée avec l’ancien schéma : importe `database/migration_v2.sql`)
2. `cp config/.env.example config/.env` puis remplis DB_*, OPENAI_API_KEY et PAYMENT_WEBHOOK_SECRET.
3. Lance en local : `php -S localhost:8000 -t public public/index.php`
   (en production : le DocumentRoot d’Apache/Nginx doit pointer sur `public/`).
4. Ouvre http://localhost:8000, crée 2 comptes (2 navigateurs différents), clique sur « Tête-à-tête » dans les deux : ils sont mis en relation.

## Structure
- `public/` : index.php (routeur), assets (CSS, JS, stickers) — seul dossier accessible depuis le web
- `app/core/` : Config, Database (PDO), Controller (CSRF, JSON, vues)
- `app/models/` : User, Room (file d’attente, appariement, invitations), Message, Game (4 jeux), Subscription, PaymentGateway
- `app/controllers/` : Auth, Lobby, Chat, Game, Subscription, Ai
- `app/views/` : pages HTML
- `storage/voices/` : messages vocaux (hors dossier public, servis aux membres du salon uniquement)
- `database/schema.sql` : tables

## Comment ça marche
- **Sans compte** : à la première visite, un profil « invité » est créé automatiquement (un animal et un prénom ivoirien, ex. 🐘 `Kouassi_472`, cookie de 30 jours). Il peut tout utiliser (salons, jeux, stickers, vocaux dans la limite de 7/jour). Le compte (email + mot de passe) n’est demandé qu’au moment de s’abonner : le profil invité est alors conservé et promu en compte.
- **Présence** : invités et membres sont comptés dans « en ligne » tant qu’ils sont actifs sur le site (moins de 40 s).
- **En ligne** : chaque requête authentifiée met à jour `last_seen` ; est « en ligne » qui a bougé il y a moins de 40 s.
- **Appariement** : le joueur entre dans la table `queue` ; quand il y a assez de monde (2 ou 3), un salon est créé (verrou MySQL contre les doublons).
- **Invitation** : `POST /invite/create` crée un salon « ouvert » et un code aléatoire ; celui qui ouvre le lien le rejoint. Le lien ne contient aucune info sur l’invitant.
- **Synchronisation** : le navigateur interroge `/room/ID/poll` toutes les 1,5 s (messages + état du jeu). Chaque coup est appliqué dans une transaction MySQL, donc tous les joueurs voient le même état.
- **Vocaux** : 7 par jour gratuits (comptés en base), au-delà `402` → page d’abonnement.
- **IA** : le navigateur appelle `/room/ID/ai` ; seul le serveur connaît la clé OpenAI. 5 aides gratuites/jour.
- **Abonnements** : 500 / 1 mois, 1000 / 3 mois, 2000 / 1 an (FCFA dans `config.php`). En `APP_ENV=dev` le paiement est simulé ; en production, branche ton fournisseur dans `PaymentGateway.php`, qui appelle `POST /subscription/webhook` (signature HMAC dans `X-Signature`).
- **Avatars** : 28 animaux de la forêt gratuits ; 4 avatars spéciaux (🦄 🐉 🦚 🦩) réservés aux abonnés (vérifié côté serveur).

## À savoir
- **Capture d’écran** : un site web ne peut pas l’empêcher. Le code détecte les raccourcis, floute la page quand elle perd le focus et envoie un non-abonné vers le paiement. Pour un vrai blocage, il faut une appli Android (FLAG_SECURE).
- Mets le site en HTTPS en production, et pense à limiter les tentatives de connexion et à modérer les messages (utilisateurs inconnus entre eux).
- Pour des milliers d’utilisateurs, remplace le polling par WebSocket (Ratchet, Node.js…).

- Nettoyage conseillé (tâche planifiée) : `DELETE FROM users WHERE is_guest=1 AND last_seen < NOW() - INTERVAL 30 DAY;`
- Limite connue : un invité qui efface ses cookies repart avec 7 vocaux neufs. Pour durcir, ajoute une limite par adresse IP.

## Avec WAMP / XAMPP (Windows)
1. Mets le dossier `ogrin` dans `www` (WAMP) ou `htdocs` (XAMPP).
2. Importe `database/schema.sql` dans phpMyAdmin (onglet « Importer »).
3. Dans `config/.env` : `DB_USER=root`, `DB_PASS=` (vide par défaut), `APP_URL=http://localhost`.
4. Active `mod_rewrite` (WAMP : clic gauche sur l’icône > Apache > Modules Apache > rewrite_module) et vérifie que `AllowOverride All` est actif pour le dossier.
5. Ouvre http://localhost/ogrin/public/

## Pages (version 2)
- **Accueil** (`/`) : tables, personnages animés et mélodie (Web Audio, démarre au premier toucher). Boutons Jouer, Kouman, Âme sœur.
- **Jouer** (`/jeux`) : tirage au sort d’un adversaire, puis les 4 jeux synchronisés.
- **Kouman** (`/kouman`) : discussion (tête-à-tête, table à trois, invitation par lien) avec « écrit… », vocaux, stickers, aide IA.
- **Âme sœur** (`/ame-soeur`) : l’utilisateur indique son sexe et confirme avoir 18 ans ; il est mis en relation avec une personne du sexe opposé.
- **Avatar** : attribué automatiquement (animal de la forêt) à la création du profil, non modifiable.
- **Effacement** : à la fin d’une discussion (quelqu’un quitte, passe au suivant, ou n’est plus vu depuis 2 minutes), tous les messages, vocaux et parties du salon sont supprimés. Seul un signalement (bouton 🚩) conserve les 30 derniers messages texte pour la modération.
- **Âme sœur : limites** : le sexe et l’âge sont déclaratifs et ne peuvent pas être vérifiés. Avant une mise en ligne publique, exige un compte vérifié (téléphone ou pièce) pour cette section et prévois la modération des signalements.

## Interlocuteur parti, attente et IA (version 3)
- Si l'interlocuteur quitte, la discussion est arrêtée (messages effacés) et la personne restée seule est remise **en tête de la file d'attente** : elle est jumelée au prochain utilisateur libre (même type de salon ; en Âme sœur, du sexe opposé).
- Si personne n'est libre pendant plus de 10 secondes, la page propose 4 jeux contre l'IA intégrée (joueur automatique, sans coût OpenAI). Dès qu'un vrai utilisateur est trouvé, la page redirige vers le salon.
- Un petit son (généré par le navigateur) accompagne l'envoi de chaque message, sticker ou vocal.

## Parties longues (version 4)
Chaque partie de Devinette, Pierre-Papier-Ciseaux et Pass ou Match compte **12 manches** (constante `Game::ROUNDS`). 24 devinettes et 24 sujets de Pass ou Match sont fournis ; 12 sont tirés au hasard par partie. Dans la devinette, le bouton « Passer » révèle la réponse et passe à la suivante. Les mêmes parties de 12 manches existent contre l'IA pendant l'attente.

## Jeux à deux (version 5)
Fichier `app/models/TwoPlayer.php` : Puissance 4, Dames (8x8, prise obligatoire et en chaîne, dames), Bataille navale (8x8, flottes placées au hasard, touché = on rejoue), Mémoire (12 paires), Pendu à deux (rôles inversés à chaque revanche), Plus ou moins (nombre secret 1-100). Base existante : importe `database/migration_v5.sql`.

## Quiz duel et rapidité (version 6)
- **Quiz duel** : 32 questions (Côte d'Ivoire, Afrique, culture générale), 12 par partie, 4 choix. Le premier à répondre juste marque ; une mauvaise réponse te bloque pour la question. La bonne réponse n'est jamais envoyée au navigateur avant la fin de la question. Pour ajouter des questions : constante `QUIZ` dans `TwoPlayer.php`.
- **Vitesse** : verrou de session libéré sur les requêtes de lecture ; profil gardé 20 s en session ; poll du salon en 3 requêtes ; recherche d'interlocuteur sans verrou quand la file est vide ; nettoyage des salons limité à 1 fois / 30 s ; index SQL (`database/migration_v6.sql`) ; interrogation adaptative (1 s en activité, 2,5 s au repos, 5 s onglet caché) ; message affiché instantanément chez l'expéditeur ; compression et cache des fichiers CSS/JS.
- **Conseils serveur** : active OPcache dans `php.ini` (`opcache.enable=1`, WAMP : menu PHP > php.ini) et le module Apache `deflate`/`expires`. Pour des centaines d'utilisateurs simultanés, remplace l'interrogation par des WebSockets.

## Déploiement gratuit : Render (site) + TiDB Cloud (base MySQL)
1. **Base** : crée un cluster TiDB Cloud Starter, ouvre « Connect », note l'hôte, le port (4000), l'utilisateur et le mot de passe. Importe `database/schema.sql` (tout est créé dans la base `OGRINES`).
2. **Code** : pousse le projet sur GitHub **sans clé secrète** (la clé OpenAI va uniquement dans les variables d'environnement de Render, ou dans `config/.env` en local).
3. **Render** : New + > Blueprint > ton dépôt > Apply. Remplis les variables demandées (`APP_URL`, `DB_HOST`, `DB_USER`, `DB_PASS`, `OPENAI_API_KEY`).
4. Après le premier déploiement, copie l'adresse du site (https://….onrender.com) dans `APP_URL` puis redéploie : elle sert aux liens d'invitation.
- Offre gratuite : le site s'endort après un moment sans visite (premier chargement lent) et les fichiers écrits sur le disque (vocaux, sessions) sont perdus à chaque redémarrage.
- `APP_ENV=production` désactive le faux paiement : branche un vrai fournisseur dans `PaymentGateway.php` avant d'ouvrir les abonnements.
