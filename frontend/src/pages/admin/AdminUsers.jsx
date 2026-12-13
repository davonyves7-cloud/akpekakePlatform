import { useState } from 'react';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Notice, PageHeader, Pager, Select, Table } from '../../components/ui';
import { dateTime } from '../../format';

const ROLES = { admin: 'Administrateur', owner: 'Propriétaire', manager: 'Gestionnaire', courier: 'Livreur' };
export default function AdminUsers() {
  const [f, setF] = useState({ role: '', page: 1 });
  const q = useFetch('/admin/users', f);
  const [msg, setMsg] = useState(null);
  const toggle = async (u) => { try { await api.put(`/admin/users/${u.id}/active`, { is_active: !u.is_active }); q.reload(); } catch (e) { setMsg(errMsg(e)); } };
  return (<><PageHeader title="Comptes" />{msg && <Notice tone="red">{msg}</Notice>}
    <Select id="r" label="Rôle" value={f.role} onChange={(e) => setF({ role: e.target.value, page: 1 })}><option value="">Tous</option>{Object.entries(ROLES).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</Select>
    <Async q={q}>{(d) => (<><Table rows={d.data} columns={[{ label: 'Nom', render: (u) => <strong>{u.name}</strong> }, { label: 'Email', key: 'email' }, { label: 'Rôle', render: (u) => ROLES[u.role] }, { label: 'Inscrit', render: (u) => dateTime(u.created_at) },
      { label: 'Statut', render: (u) => <Badge tone={u.is_active ? 'green' : 'red'}>{u.is_active ? 'Actif' : 'Suspendu'}</Badge> }, { label: 'Actions', render: (u) => <Button variant={u.is_active ? 'danger' : 'outline'} onClick={() => toggle(u)}>{u.is_active ? 'Suspendre' : 'Réactiver'}</Button> }]} />
      <Pager page={d.current_page} last={d.last_page} onChange={(p) => setF({ ...f, page: p })} /></>)}</Async></>);
}
