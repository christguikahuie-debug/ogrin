<?php
// Toutes les valeurs sensibles viennent de config/.env (jamais du code ni du navigateur).
return [
 'db'=>['host'=>getenv('DB_HOST')?:'127.0.0.1','port'=>getenv('DB_PORT')?:'3306','ssl_ca'=>getenv('DB_SSL_CA')?:'','name'=>getenv('DB_NAME')?:'OGRINES','user'=>getenv('DB_USER')?:'root','pass'=>getenv('DB_PASS')?:''],
 'openai'=>['key'=>getenv('OPENAI_API_KEY')?:'','model'=>getenv('OPENAI_MODEL')?:'gpt-4o-mini'],
 'env'=>getenv('APP_ENV')?:'dev',
 'frontend_urls'=>array_values(array_filter(array_map(fn($u) => rtrim(trim($u), '/'), explode(',', getenv('FRONTEND_URL')?:'http://localhost:5500,http://127.0.0.1:5500,http://localhost')))),
 'secret'=>getenv('APP_SECRET')?:'',
 'stickers'=>['s1.svg','s2.svg','s3.svg','s4.svg','s5.svg','s6.svg'], // fichiers du dossier frontend/assets/stickers
 'webhook_secret'=>getenv('PAYMENT_WEBHOOK_SECRET')?:'change-me',
 'currency'=>'FCFA',
 'plans'=>[
  'month'=>['label'=>'1 mois','amount'=>500,'days'=>30],
  'quarter'=>['label'=>'3 mois','amount'=>1000,'days'=>90],
  'year'=>['label'=>'1 an','amount'=>2000,'days'=>365],
 ],
 'free_voice_per_day'=>7,'free_avatars'=>28,'free_ai_per_day'=>5,
 // 28 animaux de la forêt, attribués automatiquement (l'utilisateur ne choisit pas).
 'avatars'=>['🐘','🦍','🐒','🦧','🐆','🐅','🐗','🦌','🐻','🦊','🐺','🦔','🦝','🦡','🐇','🦉','🦜','🐍','🐸','🦅','🐢','🦎','🦥','🦫','🦦','🦛','🐃','🦇'],
];
