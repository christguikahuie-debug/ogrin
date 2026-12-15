<?php
// Toutes les valeurs sensibles viennent de config/.env (jamais du code ni du navigateur).
return [
    'db' => ['host' => getenv('DB_HOST') ?: '127.0.0.1', 'name' => getenv('DB_NAME') ?: 'OGRINES', 'user' => getenv('DB_USER') ?: 'root', 'pass' => getenv('DB_PASS') ?: ''],
    'openai' => ['key' => getenv('OPENAI_API_KEY') ?: '', 'model' => getenv('OPENAI_MODEL') ?: 'gpt-4o-mini'],
    'env' => getenv('APP_ENV') ?: 'dev',
    'app_url' => rtrim(getenv('APP_URL') ?: 'http://localhost:8000', '/'),
    'webhook_secret' => getenv('PAYMENT_WEBHOOK_SECRET') ?: 'change-me',
    'currency' => 'FCFA',
    'plans' => [
        'month' => ['label' => '1 mois', 'amount' => 500, 'days' => 30],
        'quarter' => ['label' => '3 mois', 'amount' => 1000, 'days' => 90],
        'year' => ['label' => '1 an', 'amount' => 2000, 'days' => 365],
    ],
    'free_voice_per_day' => 7,
    'free_avatars' => 28,
    'free_ai_per_day' => 5,
    // 28 animaux de la forêt, attribués automatiquement (l'utilisateur ne choisit pas).
    'avatars' => ['🐘', '🦍', '🐒', '🦧', '🐆', '🐅', '🐗', '🦌', '🐻', '🦊', '🐺', '🦔', '🦝', '🦡', '🐇', '🦉', '🦜', '🐍', '🐸', '🦅', '🐢', '🦎', '🦥', '🦫', '🦦', '🦛', '🐃', '🦇'],
];
