import axios from 'axios';

export const TOKEN_KEY = 'ak_token';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api/v1',
  headers: { Accept: 'application/json' },
  timeout: 20000,
});

api.interceptors.request.use((c) => {
  const t = localStorage.getItem(TOKEN_KEY);
  if (t) c.headers.Authorization = `Bearer ${t}`;
  return c;
});

api.interceptors.response.use(
  (r) => r,
  (e) => {
    if (e.response?.status === 401 && !String(e.config?.url).includes('auth/login')) {
      localStorage.removeItem(TOKEN_KEY);
      window.dispatchEvent(new Event('ak:unauthorized'));
    }
    return Promise.reject(e);
  },
);

export const errMsg = (e) => {
  if (!e.response) return 'Impossible de joindre le serveur. Vérifiez votre connexion.';
  const d = e.response.data;
  if (d?.errors) return Object.values(d.errors)[0]?.[0] || d.message;
  return d?.message || 'Une erreur est survenue.';
};
export const fieldErrors = (e) => e.response?.data?.errors || {};
export const errCode = (e) => e.response?.data?.code;

export default api;
