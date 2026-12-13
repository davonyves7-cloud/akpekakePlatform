import { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { useAuth, homeFor } from '../../auth';
import { errMsg } from '../../api';
import { Button, Input, Notice, Card } from '../../components/ui';

export default function Login() {
  const { login } = useAuth();
  const nav = useNavigate();
  const loc = useLocation();
  const [f, setF] = useState({ email: '', password: '' });
  const [st, setSt] = useState({ loading: false, err: null });
  const submit = async (e) => {
    e.preventDefault();
    setSt({ loading: true, err: null });
    try { const d = await login(f.email, f.password); nav(loc.state?.from || homeFor(d.user.role), { replace: true }); }
    catch (x) { setSt({ loading: false, err: errMsg(x) }); }
  };
  return (
    <div className="auth-box"><h1>Connexion</h1>
      <Card className="mt"><form onSubmit={submit}>
        {st.err && <Notice tone="red">{st.err}</Notice>}
        <Input id="email" label="Email" type="email" autoComplete="email" value={f.email} onChange={(e) => setF({ ...f, email: e.target.value })} required />
        <Input id="password" label="Mot de passe" type="password" autoComplete="current-password" value={f.password} onChange={(e) => setF({ ...f, password: e.target.value })} required />
        <Button type="submit" loading={st.loading} className="btn-block btn-lg">Se connecter</Button>
        <p className="mt"><Link to="/mot-de-passe-oublie">Mot de passe oublié ?</Link></p>
        <p>Pas encore de compte ? <Link to="/inscription">Créer un compte</Link></p>
      </form></Card></div>
  );
}
