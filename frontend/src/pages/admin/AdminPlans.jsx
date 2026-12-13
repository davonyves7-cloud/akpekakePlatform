import { useState } from 'react';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Input, Modal, Notice, PageHeader, Table, Textarea } from '../../components/ui';
import { money } from '../../format';

const FEATURES = [['confirmation', 'Assistant de confirmation'], ['couriers', 'Livreurs'], ['reports', 'Rapports'], ['team', 'Équipe']];
function Form({ plan, onClose, onSaved }) {
  const [f, setF] = useState({ slug: '', name: '', description: '', price_xof: 0, duration_days: 30, max_orders_per_month: '', features: [], is_active: true, position: 0, ...plan });
  const [err, setErr] = useState(null);
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  const submit = async (e) => {
    e.preventDefault();
    const b = { ...f, price_xof: Number(f.price_xof), duration_days: Number(f.duration_days), position: Number(f.position), max_orders_per_month: f.max_orders_per_month === '' || f.max_orders_per_month === null ? null : Number(f.max_orders_per_month) };
    try { plan?.id ? await api.put(`/admin/plans/${plan.id}`, b) : await api.post('/admin/plans', b); onSaved(); } catch (x) { setErr(errMsg(x)); }
  };
  return (<Modal title={plan?.id ? `Offre ${plan.name}` : 'Nouvelle offre'} onClose={onClose}><form onSubmit={submit}>{err && <Notice tone="red">{err}</Notice>}
    {!plan?.id && <Input id="sl" label="Identifiant (slug)" value={f.slug} onChange={set('slug')} />}
    <Input id="nm" label="Nom" value={f.name} onChange={set('name')} />
    <Textarea id="desc" label="Description" value={f.description || ''} onChange={set('description')} />
    <Input id="pr" label="Prix de la période (FCFA)" type="number" min="0" value={f.price_xof} onChange={set('price_xof')} />
    <Input id="duration" label="Durée de la période (jours)" type="number" min="1" max="3650" value={f.duration_days ?? 30} onChange={set('duration_days')} />
    <Input id="mx" label="Commandes max / mois (vide = illimité)" type="number" value={f.max_orders_per_month ?? ''} onChange={set('max_orders_per_month')} /><Input id="po" label="Position" type="number" value={f.position} onChange={set('position')} />
    <fieldset style={{ border: 0, padding: 0 }}><legend className="muted sm">Fonctionnalités</legend>{FEATURES.map(([k, l]) => <label key={k} className="row" style={{ minHeight: 40 }}><input type="checkbox" style={{ width: 20, height: 20 }} checked={f.features.includes(k)} onChange={() => setF({ ...f, features: f.features.includes(k) ? f.features.filter((x) => x !== k) : [...f.features, k] })} />{l}</label>)}</fieldset>
    <label className="row" style={{ minHeight: 40 }}><input type="checkbox" style={{ width: 20, height: 20 }} checked={!!f.is_active} onChange={(e) => setF({ ...f, is_active: e.target.checked })} />Offre visible et souscriptible</label>
    <Button type="submit" className="btn-block">Enregistrer</Button></form></Modal>);
}
export default function AdminPlans() {
  const q = useFetch('/admin/plans');
  const [edit, setEdit] = useState(null);
  return (<><PageHeader title="Offres" actions={<Button variant="success" onClick={() => setEdit({})}>+ Nouvelle offre</Button>} />
    <Async q={q}>{(d) => <Table rows={d} columns={[{ label: 'Offre', render: (p) => <strong>{p.name}</strong> }, { label: 'Description', key: 'description' }, { label: 'Prix / durée', render: (p) => `${money(p.price_xof)} / ${p.duration_days} jours` }, { label: 'Limite', render: (p) => p.max_orders_per_month || 'Illimitée' },
      { label: 'Fonctionnalités', render: (p) => (p.features || []).join(', ') || '—' }, { label: 'Statut', render: (p) => <Badge tone={p.is_active ? 'green' : 'gray'}>{p.is_active ? 'Active' : 'Masquée'}</Badge> }, { label: 'Actions', render: (p) => <Button variant="outline" onClick={() => setEdit(p)}>Modifier</Button> }]} />}</Async>
    {edit && <Form plan={edit} onClose={() => setEdit(null)} onSaved={() => { setEdit(null); q.reload(); }} />}</>);
}
