import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import api, { TOKEN_KEY } from './api';

const Ctx = createContext(null);
export const useAuth = () => useContext(Ctx);

export function AuthProvider({ children }) {
  const [me, setMe] = useState(null);
  const [loading, setLoading] = useState(!!localStorage.getItem(TOKEN_KEY));

  const refresh = useCallback(async () => {
    if (!localStorage.getItem(TOKEN_KEY)) { setMe(null); setLoading(false); return; }
    try { setMe((await api.get('/auth/me')).data); } catch { setMe(null); } finally { setLoading(false); }
  }, []);

  useEffect(() => { refresh(); }, [refresh]);
  useEffect(() => {
    const h = () => setMe(null);
    window.addEventListener('ak:unauthorized', h);
    return () => window.removeEventListener('ak:unauthorized', h);
  }, []);

  const login = async (email, password) => {
    const { data } = await api.post('/auth/login', { email, password });
    localStorage.setItem(TOKEN_KEY, data.token);
    setMe(data);
    return data;
  };
  const register = async (payload) => {
    const { data } = await api.post('/auth/register', payload);
    localStorage.setItem(TOKEN_KEY, data.token);
    setMe(data);
    return data;
  };
  const logout = async () => {
    try { await api.post('/auth/logout'); } catch { /* token déjà invalide */ }
    localStorage.removeItem(TOKEN_KEY);
    setMe(null);
  };

  const value = useMemo(() => ({
    me, loading, login, register, logout, refresh,
    user: me?.user, role: me?.user?.role, business: me?.business, plan: me?.plan,
    can: (perm) => !!me?.permissions?.includes(perm),
    hasFeature: (f) => !!me?.plan?.features?.includes(f),
  }), [me, loading, refresh]);

  return <Ctx.Provider value={value}>{children}</Ctx.Provider>;
}

export const homeFor = (role) => ({ admin: '/admin', courier: '/livreur' }[role] || '/app');
