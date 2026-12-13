import { useState } from 'react';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Button, Empty, Notice, PageHeader, Pager, Select, StatusBadge, Table } from '../../components/ui';
import { DELIVERY, FAILURE } from '../../labels';
import { money, dateTime } from '../../format';

export default function Deliveries() {
  const [f, setF] = useState({ status: '', page: 1 });
  const q = useFetch('/deliveries', f);
  const [msg, setMsg] = useState(null);
  const act = async (id, path, label) => {
    if (!window.confirm(label)) return;
    try { await api.post(`/deliveries/${id}/${path}`); setMsg({ tone: 'green', text: 'Mise à jour effectuée.' }); q.reload(); } catch (e) { setMsg({ tone: 'red', text: errMsg(e) }); }
  };
  return (
    <>
      <PageHeader title="Suivi des livraisons" />
      {msg && <Notice tone={msg.tone}>{msg.text}</Notice>}
      <Select id="st" label="Statut" value={f.status} onChange={(e) => setF({ status: e.target.value, page: 1 })}><option value="">Tous</option>{['assigned', 'out_for_delivery', 'delivered', 'failed', 'returned'].map((s) => <option key={s} value={s}>{DELIVERY[s === 'assigned' ? 'assigned' : s][0]}</option>)}</Select>
      <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucune livraison" text="Attribuez une commande confirmée à un livreur depuis sa fiche." />}>{(d) => (<>
        <Table rows={d.data} columns={[{ label: 'Commande', render: (x) => <strong>{x.order?.reference}</strong> }, { label: 'Client', render: (x) => x.order?.customer_name },
          { label: 'Quartier', render: (x) => x.order?.district || '—' }, { label: 'À encaisser', render: (x) => money(x.order?.amount_due) }, { label: 'Livreur', render: (x) => x.courier?.name },
          { label: 'Statut', render: (x) => <StatusBadge map={DELIVERY} value={x.status === 'assigned' ? 'assigned' : x.status} /> }, { label: 'Motif', render: (x) => FAILURE[x.failure_reason] || '—' }, { label: 'Mis à jour', render: (x) => dateTime(x.updated_at) },
          { label: 'Actions', render: (x) => (<span className="row">
            {['assigned', 'out_for_delivery'].includes(x.status) && <Button variant="outline" onClick={() => act(x.id, 'vendor-confirm', 'Confirmer cette livraison comme effectuée ?')}>Confirmer livrée</Button>}
            {x.status === 'failed' && <Button variant="outline" onClick={() => act(x.id, 'return', 'Marquer le colis comme retourné au vendeur ?')}>Retour reçu</Button>}</span>) }]} />
        <Pager page={d.current_page} last={d.last_page} onChange={(p) => setF({ ...f, page: p })} /></>)}</Async>
    </>
  );
}
