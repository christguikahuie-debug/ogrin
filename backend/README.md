# Backend O’GRIN (API PHP 8.1+ / MySQL, MVC)
Ne renvoie que du JSON. Racine : `public/index.php` (routeur) ; `app/core` (Config, Database, Controller, Token), `app/models`, `app/controllers`.

## Variables d'environnement (fichier `config/.env` en local, tableau de bord sur Render)
`DB_HOST DB_PORT DB_NAME DB_USER DB_PASS DB_SSL_CA` · `APP_ENV` (production en ligne) · `APP_SECRET` (signe les connexions) · `FRONTEND_URL` (site autorisé en CORS, séparer par des virgules) · `OPENAI_API_KEY OPENAI_MODEL` · `PAYMENT_WEBHOOK_SECRET`.

## Routes
`GET /home` · `POST /auth/guest|login|register` · `GET /auth/me` · `POST /lobby/join|cancel` · `GET /lobby/status` · `POST /invite/create|accept` ·
`GET /room/{id}/poll` · `POST /room/{id}/send|typing|voice|leave|report|ai` · `POST /room/{id}/game/start|move` · `GET /audio/{id}` ·
`GET /subscription/plans` · `POST /subscription/checkout|confirm(dev)|webhook` · `POST /security/capture` · `GET /health`.
Authentification : en-tête `Authorization: Bearer <jeton>` (obtenu par `/auth/guest`, `/auth/login` ou `/auth/register`).

## Local
`php -S localhost:8000 -t public public/index.php` (ou WAMP), base importée depuis `database/schema.sql`.
