import { useState } from 'react';
import { Link } from 'react-router-dom';
import api, { errMsg } from '../../api';
import { Button, Input, Notice, Card } from '../../components/ui';

export default function Forgot() {
  const [email, setEmail] = useState('');
  const [st, setSt] = useState({ loading: false, ok: null, err: null });
  const submit = async (e) => {
    e.preventDefault();
    setSt({ loading: true, ok: null, err: null });
    try { const { data } = await api.post('/auth/forgot-password', { email }); setSt({ loading: false, ok: data.message, err: null }); }
    catch (x) { setSt({ loading: false, ok: null, err: errMsg(x) }); }
  };
  return (
    <div className="auth-box"><h1>Mot de passe oublié</h1>
      <Card className="mt"><form onSubmit={submit}>
        {st.ok && <Notice tone="green">{st.ok}</Notice>}{st.err && <Notice tone="red">{st.err}</Notice>}
        <Input id="fe" label="Email" type="email" value={email} onChange={(e) => setEmail(e.target.value)} required />
        <Button type="submit" loading={st.loading} className="btn-block">Envoyer le lien</Button>
        <p className="mt"><Link to="/connexion">Retour à la connexion</Link></p>
      </form></Card></div>
  );
}
