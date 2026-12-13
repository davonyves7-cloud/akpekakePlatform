import { useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import api, { errMsg } from '../../api';
import { Button, Input, Notice, Card } from '../../components/ui';

export default function Reset() {
  const [sp] = useSearchParams();
  const [f, setF] = useState({ password: '', password_confirmation: '' });
  const [st, setSt] = useState({ loading: false, ok: null, err: null });
  const submit = async (e) => {
    e.preventDefault();
    setSt({ loading: true, ok: null, err: null });
    try { const { data } = await api.post('/auth/reset-password', { ...f, token: sp.get('token'), email: sp.get('email') }); setSt({ loading: false, ok: data.message, err: null }); }
    catch (x) { setSt({ loading: false, ok: null, err: errMsg(x) }); }
  };
  return (
    <div className="auth-box"><h1>Nouveau mot de passe</h1>
      <Card className="mt"><form onSubmit={submit}>
        {st.ok && <Notice tone="green">{st.ok} <Link to="/connexion">Se connecter</Link></Notice>}{st.err && <Notice tone="red">{st.err}</Notice>}
        <Input id="p1" label="Nouveau mot de passe" type="password" value={f.password} onChange={(e) => setF({ ...f, password: e.target.value })} required />
        <Input id="p2" label="Confirmer" type="password" value={f.password_confirmation} onChange={(e) => setF({ ...f, password_confirmation: e.target.value })} required />
        <Button type="submit" loading={st.loading} className="btn-block">Modifier</Button>
      </form></Card></div>
  );
}
