import { useState } from 'react';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Empty, Input, Notice, PageHeader, Pager, Table } from '../../components/ui';
import { dateTime } from '../../format';

export default function AdminBusinesses() {
  const [f, setF] = useState({ q: '', page: 1 });
  const q = useFetch('/admin/businesses', f);
  const [msg, setMsg] = useState(null);
  const toggle = async (b) => {
    const to = b.status === 'active' ? 'suspended' : 'active';
    if (!window.confirm(to === 'suspended' ? `Suspendre ${b.name} ?` : `Réactiver ${b.name} ?`)) return;
    try { await api.put(`/admin/businesses/${b.id}/status`, { status: to }); q.reload(); } catch (e) { setMsg(errMsg(e)); }
  };
  return (<><PageHeader title="Vendeurs" />{msg && <Notice tone="red">{msg}</Notice>}
    <Input id="s" label="Recherche" value={f.q} onChange={(e) => setF({ q: e.target.value, page: 1 })} />
    <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucune boutique" />}>{(d) => (<>
      <Table rows={d.data} columns={[{ label: 'Boutique', render: (b) => <strong>{b.name}</strong> }, { label: 'Propriétaire', render: (b) => `${b.owner?.name} (${b.owner?.email})` }, { label: 'Offre', render: (b) => b.plan || <Badge tone="red">Expirée</Badge> },
        { label: 'Fin', render: (b) => dateTime(b.subscription_ends_at) }, { label: 'Commandes', key: 'orders_count' }, { label: 'Statut', render: (b) => <Badge tone={b.status === 'active' ? 'green' : 'red'}>{b.status === 'active' ? 'Actif' : 'Suspendu'}</Badge> },
        { label: 'Actions', render: (b) => <Button variant={b.status === 'active' ? 'danger' : 'outline'} onClick={() => toggle(b)}>{b.status === 'active' ? 'Suspendre' : 'Réactiver'}</Button> }]} />
      <Pager page={d.current_page} last={d.last_page} onChange={(p) => setF({ ...f, page: p })} /></>)}</Async></>);
}
