import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../../auth';
import { errMsg, fieldErrors } from '../../api';
import { Button, Input, Notice, Card } from '../../components/ui';

export default function Register() {
  const { register } = useAuth();
  const nav = useNavigate();
  const [f, setF] = useState({ business_name: '', name: '', email: '', phone: '', password: '', password_confirmation: '' });
  const [st, setSt] = useState({ loading: false, err: null, fields: {} });
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  const submit = async (e) => {
    e.preventDefault();
    setSt({ loading: true, err: null, fields: {} });
    try { await register(f); nav('/app', { replace: true }); }
    catch (x) { setSt({ loading: false, err: errMsg(x), fields: fieldErrors(x) }); }
  };
  const E = (k) => st.fields[k]?.[0];
  return (
    <div className="auth-box"><h1>Créer mon compte</h1><p className="muted">Offre Découverte gratuite, sans carte bancaire.</p>
      <Card className="mt"><form onSubmit={submit} noValidate>
        {st.err && <Notice tone="red">{st.err}</Notice>}
        <Input id="bn" label="Nom de la boutique" value={f.business_name} onChange={set('business_name')} error={E('business_name')} required />
        <Input id="nm" label="Votre nom" value={f.name} onChange={set('name')} error={E('name')} required />
        <Input id="em" label="Email" type="email" autoComplete="email" value={f.email} onChange={set('email')} error={E('email')} required />
        <Input id="ph" label="Téléphone" inputMode="tel" value={f.phone} onChange={set('phone')} error={E('phone')} hint="Ex. 90 12 34 56" />
        <Input id="pw" label="Mot de passe" type="password" autoComplete="new-password" value={f.password} onChange={set('password')} error={E('password')} hint="8 caractères minimum, avec lettres et chiffres" required />
        <Input id="pc" label="Confirmer le mot de passe" type="password" autoComplete="new-password" value={f.password_confirmation} onChange={set('password_confirmation')} required />
        <Button type="submit" loading={st.loading} className="btn-block btn-lg" variant="success">Créer mon compte</Button>
        <p className="mt">Déjà inscrit ? <Link to="/connexion">Se connecter</Link></p>
      </form></Card></div>
  );
}
