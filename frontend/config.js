// Adresse de l'API (le backend sur Render). À modifier avant de déployer sur Vercel.
window.OGRIN_API = 'https://REMPLACE-MOI.onrender.com';
// En local (WAMP), le site appelle le backend installé sur ton ordinateur :
if (['localhost', '127.0.0.1'].includes(location.hostname)) window.OGRIN_API = 'http://localhost/ogrin/backend/public';
