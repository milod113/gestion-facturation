import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
// Meme nom que App\Http\Middleware\ValidateCsrfToken::COOKIE (distinct de l'application inventaire).
window.axios.defaults.xsrfCookieName = 'XSRF-TOKEN-FACTURATION';
