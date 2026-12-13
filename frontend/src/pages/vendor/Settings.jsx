import { useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import api, { errMsg, fieldErrors } from '../../api';
import useFetch from '../../useFetch';
import { useAuth } from '../../auth';
import { Async, Badge, Button, Card, Input, Notice, PageHeader, Select } from '../../components/ui';

const useSave = () => {
  const [st, setSt] = useState({ loading: false, ok: null, err: null, fields: {} });
  const run = async (fn) => { setSt({ loading: true, ok: null, err: null, fields: {} }); try { await fn(); setSt({ loading: false, ok: 'Enregistré.', err: null, fields: {} }); } catch (e) { setSt({ loading: false, ok: null, err: errMsg(e), fields: fieldErrors(e) }); } };
  return [st, run];
};
const Msg = ({ st }) => <>{st.ok && <Notice tone="green">{st.ok}</Notice>}{st.err && <Notice tone="red">{st.err}</Notice>}</>;

function Account() {
  const { user, refresh } = useAuth();
  const [f, setF] = useState({ name: user.name, phone: user.phone || '', current_password: '', password: '', password_confirmation: '' });
  const [st, run] = useSave();
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  const submit = (e) => { e.preventDefault(); run(async () => { const b = { name: f.name, phone: f.phone }; if (f.password) Object.assign(b, f); await api.put('/settings/account', b); await refresh(); setF({ ...f, current_password: '', password: '', password_confirmation: '' }); }); };
  return (<Card><h2>Mon compte</h2><form onSubmit={submit} noValidate><Msg st={st} />
    <Input id="a1" label="Nom" value={f.name} onChange={set('name')} error={st.fields.name?.[0]} /><Input id="a2" label="Téléphone" value={f.phone} onChange={set('phone')} />
    <h3 className="mt">Changer le mot de passe</h3>
    <Input id="a3" label="Mot de passe actuel" type="password" value={f.current_password} onChange={set('current_password')} /><Input id="a4" label="Nouveau mot de passe" type="password" value={f.password} onChange={set('password')} error={st.fields.password?.[0]} />
    <Input id="a5" label="Confirmer" type="password" value={f.password_confirmation} onChange={set('password_confirmation')} /><Button type="submit" loading={st.loading}>Enregistrer</Button></form></Card>);
}

function Shop() {
  const { business, refresh } = useAuth();
  const [f, setF] = useState({ name: business.name, phone: business.phone || '', address: business.address || '' });
  const [st, run] = useSave();
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  return (<Card><h2>Boutique</h2><form onSubmit={(e) => { e.preventDefault(); run(async () => { await api.put('/settings/business', f); await refresh(); }); }}><Msg st={st} />
    <Input id="b1" label="Nom de la boutique" value={f.name} onChange={set('name')} /><Input id="b2" label="Téléphone" value={f.phone} onChange={set('phone')} /><Input id="b3" label="Adresse" value={f.address} onChange={set('address')} />
    <p className="muted sm">Pays : Togo · Devise : FCFA (XOF) · Fuseau : Africa/Lome</p><Button type="submit" loading={st.loading}>Enregistrer</Button></form></Card>);
}

function WhatsApp() {
  const q = useFetch('/channels');
  const [f, setF] = useState({ status: 'simulation', phone_number_id: '', waba_id: '', access_token: '' });
  const [st, run] = useSave();
  const wa = q.data?.find((c) => c.key === 'whatsapp');
  useEffect(() => { if (wa) setF((x) => ({ ...x, status: wa.status === 'not_available' ? 'simulation' : wa.status, phone_number_id: wa.phone_number_id || '' })); }, [wa?.status, wa?.phone_number_id]);
  const hook = `${(import.meta.env.VITE_API_URL || `${window.location.origin}/api/v1`).replace(/\/$/, '')}/webhooks/whatsapp`;
  return (<>
    <Card><h2>WhatsApp Business (API officielle)</h2>
      <Async q={q}>{(d) => (<form onSubmit={(e) => { e.preventDefault(); run(async () => { await api.put('/channels/whatsapp', f); setF({ ...f, access_token: '' }); q.reload(); }); }}><Msg st={st} />
        <Notice tone={f.status === 'connected' ? 'green' : 'orange'}>{f.status === 'connected' ? 'Mode réel : les messages partent via l’API WhatsApp Business.' : 'Mode simulation : aucun message réel n’est envoyé.'}</Notice>
        <Select id="ws" label="Mode" value={f.status} onChange={(e) => setF({ ...f, status: e.target.value })}><option value="simulation">Simulation</option><option value="connected">Connecté (réel)</option><option value="disconnected">Déconnecté</option></Select>
        <Input id="wp" label="Phone number ID" value={f.phone_number_id} onChange={(e) => setF({ ...f, phone_number_id: e.target.value })} />
        <Input id="ww" label="WhatsApp Business Account ID" value={f.waba_id} onChange={(e) => setF({ ...f, waba_id: e.target.value })} />
        <Input id="wt" label="Jeton d’accès permanent" type="password" autoComplete="off" placeholder={d.find((c) => c.key === 'whatsapp')?.has_token ? '•••••• (déjà enregistré, laissez vide pour conserver)' : ''} value={f.access_token} onChange={(e) => setF({ ...f, access_token: e.target.value })} hint="Stocké chiffré côté serveur. Jamais affiché." />
        <p className="muted sm">URL du webhook à saisir chez Meta : <code>{hook}</code></p><Button type="submit" loading={st.loading}>Enregistrer</Button></form>)}</Async></Card>
    <Card className="mt"><h2>Autres canaux</h2><Async q={q}>{(d) => d.filter((c) => c.key !== 'whatsapp').map((c) => (<div key={c.key} className="row between sm" style={{ padding: '.4rem 0' }}><span>{c.name}</span><Badge tone="gray">{c.supports_messaging ? c.status : 'Origine de commande uniquement'}</Badge></div>))}</Async>
      <p className="muted sm">Aucune intégration directe n’existe pour ces réseaux : ils servent à identifier la source de la commande.</p></Card></>);
}

function Risk() {
  const q = useFetch('/settings/risk-rules');
  const [f, setF] = useState(null);
  const [st, run] = useSave();
  useEffect(() => { if (q.data) setF({ ...q.data.rules, rate: q.data.estimated_failure_rate }); }, [q.data]);
  const LBL = { phone_incomplete: 'Numéro incomplet', missing_district: 'Quartier manquant', missing_landmark: 'Repère manquant', vague_address: 'Adresse imprécise', no_reply: 'Pas de réponse', many_changes: 'Modifications multiples', no_availability: 'Disponibilité absente', failed_history: 'Échecs antérieurs documentés' };
  return (<Card><h2>Analyse des risques</h2><Async q={q}>{() => f && (<form onSubmit={(e) => { e.preventDefault(); run(async () => { await api.put('/settings/risk-rules', { weights: f.weights, medium: f.medium, high: f.high, estimated_failure_rate: Number(f.rate) }); q.reload(); }); }}><Msg st={st} />
    <p className="muted sm">Points ajoutés à chaque critère détecté. Risque moyen et élevé à partir des seuils ci-dessous.</p>
    <div className="grid g2">{Object.keys(LBL).map((k) => <Input key={k} id={`w${k}`} label={LBL[k]} type="number" min="0" max="10" value={f.weights[k]} onChange={(e) => setF({ ...f, weights: { ...f.weights, [k]: Number(e.target.value) } })} />)}</div>
    <div className="grid g3"><Input id="rm" label="Seuil moyen" type="number" value={f.medium} onChange={(e) => setF({ ...f, medium: Number(e.target.value) })} /><Input id="rh" label="Seuil élevé" type="number" value={f.high} onChange={(e) => setF({ ...f, high: Number(e.target.value) })} />
      <Input id="rr" label="Taux d’échec supposé (0–1)" type="number" step="0.05" min="0" max="1" value={f.rate} onChange={(e) => setF({ ...f, rate: e.target.value })} hint="Sert uniquement à l’ESTIMATION des pertes évitées." /></div>
    <Button type="submit" loading={st.loading}>Enregistrer</Button></form>)}</Async></Card>);
}

const TABS = [['account', 'Compte', Account], ['shop', 'Boutique', Shop], ['wa', 'WhatsApp', WhatsApp], ['risk', 'Risques', Risk]];
export default function Settings() {
  const [searchParams, setSearchParams] = useSearchParams();
  const requestedTab = searchParams.get('tab');
  const [tab, setTab] = useState(TABS.some(([key]) => key === requestedTab) ? requestedTab : 'account');
  const { business } = useAuth();
  const Cmp = TABS.find((t) => t[0] === tab)[2];
  const changeTab = (key) => {
    setTab(key);
    setSearchParams(key === 'account' ? {} : { tab: key }, { replace: true });
  };
  return (<><PageHeader title="Paramètres" /><div className="tabs" role="tablist">{TABS.map(([k, l]) => <button key={k} role="tab" aria-selected={tab === k} className={`tab ${tab === k ? 'on' : ''}`} onClick={() => changeTab(k)}>{l}</button>)}</div>{business ? <Cmp /> : null}</>);
}
