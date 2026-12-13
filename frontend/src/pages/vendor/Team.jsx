import { useState } from 'react';
import api, { errMsg, fieldErrors } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Card, Empty, Input, Modal, Notice, PageHeader, Table } from '../../components/ui';

function Form({ catalog, onClose, onSaved }) {
  const [f, setF] = useState({ name: '', email: '', phone: '', password: '', permissions: [] });
  const [st, setSt] = useState({ loading: false, err: null, fields: {} });
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value });
  const toggle = (k) => setF({ ...f, permissions: f.permissions.includes(k) ? f.permissions.filter((x) => x !== k) : [...f.permissions, k] });
  const submit = async (e) => { e.preventDefault(); setSt({ loading: true, err: null, fields: {} }); try { await api.post('/team', f); onSaved(); } catch (x) { setSt({ loading: false, err: errMsg(x), fields: fieldErrors(x) }); } };
  const E = (k) => st.fields[k]?.[0];
  return (<Modal title="Ajouter un gestionnaire" onClose={onClose}><form onSubmit={submit} noValidate>{st.err && <Notice tone="red">{st.err}</Notice>}
    <Input id="n" label="Nom *" value={f.name} onChange={set('name')} error={E('name')} /><Input id="e" label="Email *" type="email" value={f.email} onChange={set('email')} error={E('email')} />
    <Input id="pw" label="Mot de passe initial *" type="password" value={f.password} onChange={set('password')} error={E('password')} />
    <fieldset style={{ border: 0, padding: 0, margin: '0 0 1rem' }}><legend className="muted sm">Permissions</legend>{Object.entries(catalog).map(([k, l]) => <label key={k} className="row" style={{ minHeight: 40 }}><input type="checkbox" checked={f.permissions.includes(k)} onChange={() => toggle(k)} style={{ width: 20, height: 20 }} />{l}</label>)}</fieldset>
    <Button type="submit" loading={st.loading} className="btn-block">Ajouter</Button></form></Modal>);
}

export default function Team() {
  const q = useFetch('/team');
  const [add, setAdd] = useState(false);
  const [msg, setMsg] = useState(null);
  const patch = async (m, body) => { try { await api.put(`/team/${m.id}`, body); q.reload(); } catch (e) { setMsg(errMsg(e)); } };
  return (<><PageHeader title="Équipe" actions={<Button variant="success" onClick={() => setAdd(true)}>+ Ajouter</Button>} />{msg && <Notice tone="red">{msg}</Notice>}
    <Async q={q}>{(d) => (<>
      <Table rows={d.members} columns={[{ label: 'Nom', render: (m) => <strong>{m.user.name}</strong> }, { label: 'Email', render: (m) => m.user.email }, { label: 'Rôle', render: (m) => (m.role === 'owner' ? 'Propriétaire' : 'Gestionnaire') },
        { label: 'Permissions', render: (m) => (m.role === 'owner' ? 'Toutes' : (m.permissions || []).map((p) => d.catalog[p]).join(', ') || 'Aucune') }, { label: 'Statut', render: (m) => <Badge tone={m.is_active ? 'green' : 'gray'}>{m.is_active ? 'Actif' : 'Désactivé'}</Badge> },
        { label: 'Actions', render: (m) => m.role === 'manager' && <Button variant={m.is_active ? 'danger' : 'outline'} onClick={() => patch(m, { is_active: !m.is_active })}>{m.is_active ? 'Désactiver' : 'Réactiver'}</Button> }]} />
      {add && <Form catalog={d.catalog} onClose={() => setAdd(false)} onSaved={() => { setAdd(false); q.reload(); }} />}</>)}</Async></>);
}
