import { useState } from 'react';
import { Link } from 'react-router-dom';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Empty, Input, Notice, PageHeader, Pager, Select, Table } from '../../components/ui';
import { dateTime } from '../../format';

export default function AdminBusinesses() {
  const [f, setF] = useState({ q: '', status: '', page: 1 });
  const q = useFetch('/admin/businesses', f);
  const [msg, setMsg] = useState(null);
  const toggle = async (b) => {
    const to = b.status === 'active' ? 'suspended' : 'active';
    if (!window.confirm(to === 'suspended' ? `Suspendre ${b.name} ?` : `Réactiver ${b.name} ?`)) return;
    try { await api.put(`/admin/businesses/${b.id}/status`, { status: to }); q.reload(); } catch (e) { setMsg(errMsg(e)); }
  };
  return (<><PageHeader title="Vendeurs" />{msg && <Notice tone="red">{msg}</Notice>}
    <div className="grid g2 stack-m">
      <Input id="s" label="Boutique ou propriétaire" type="search" value={f.q} onChange={(e) => setF({ ...f, q: e.target.value, page: 1 })} />
      <Select id="vendor-status" label="Statut du compte boutique" value={f.status} onChange={(e) => setF({ ...f, status: e.target.value, page: 1 })}>
        <option value="">Tous les statuts</option><option value="active">Actif</option><option value="suspended">Suspendu</option>
      </Select>
    </div>
    <div className="row between">
      <p className="muted sm">Les abonnements et paiements disposent de leurs propres historiques.</p>
      <Link to="/admin/abonnements">Gérer les abonnements</Link>
    </div>
    <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucune boutique" />}>{(d) => (<>
      <Table rows={d.data} columns={[{ label: 'Boutique', render: (b) => <><strong>{b.name}</strong><div className="muted sm">#{b.id}</div></> }, { label: 'Propriétaire', render: (b) => <>{b.owner?.name || '—'}<div className="muted sm">{b.owner?.email || '—'}</div></> }, { label: 'Offre', render: (b) => b.plan || <Badge tone="red">Expirée</Badge> },
        { label: 'Fin', render: (b) => dateTime(b.subscription_ends_at) }, { label: 'Commandes', key: 'orders_count' }, { label: 'Statut', render: (b) => <Badge tone={b.status === 'active' ? 'green' : 'red'}>{b.status === 'active' ? 'Actif' : 'Suspendu'}</Badge> },
        { label: 'Actions', render: (b) => <div className="actions">
          <Link className="btn btn-outline" to={`/admin/abonnements?q=${encodeURIComponent(b.name)}`}>Abonnement</Link>
          <Link className="btn btn-ghost" to={`/admin/paiements?business_id=${b.id}`}>Paiements</Link>
          <Button variant={b.status === 'active' ? 'danger' : 'outline'} onClick={() => toggle(b)}>{b.status === 'active' ? 'Suspendre' : 'Réactiver'}</Button>
        </div> }]} />
      <Pager page={d.current_page} last={d.last_page} onChange={(p) => setF({ ...f, page: p })} /></>)}</Async></>);
}
