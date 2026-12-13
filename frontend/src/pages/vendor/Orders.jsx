import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import useFetch from '../../useFetch';
import { Async, Empty, LinkButton, PageHeader, Pager, StatusBadge, Table, Input, Select } from '../../components/ui';
import { CONFIRMATION, DELIVERY, RISK, CHANNELS } from '../../labels';
import { money, dateTime } from '../../format';
import { useAuth } from '../../auth';

export default function Orders() {
  const nav = useNavigate();
  const { can } = useAuth();
  const [f, setF] = useState({ q: '', confirmation_status: '', risk: '', channel: '', page: 1 });
  const q = useFetch('/orders', f);
  const set = (k) => (e) => setF({ ...f, [k]: e.target.value, page: 1 });
  return (
    <>
      <PageHeader title="Commandes" actions={can('orders.manage') && <LinkButton to="/app/orders/new" variant="success">+ Nouvelle commande</LinkButton>} />
      <div className="grid g4 stack-m">
        <Input id="s" label="Recherche" placeholder="Référence, nom, téléphone" value={f.q} onChange={set('q')} />
        <Select id="cs" label="Confirmation" value={f.confirmation_status} onChange={set('confirmation_status')}><option value="">Toutes</option>{Object.entries(CONFIRMATION).map(([k, [l]]) => <option key={k} value={k}>{l}</option>)}</Select>
        <Select id="rk" label="Risque" value={f.risk} onChange={set('risk')}><option value="">Tous</option>{Object.entries(RISK).map(([k, [l]]) => <option key={k} value={k}>{l}</option>)}</Select>
        <Select id="ch" label="Canal" value={f.channel} onChange={set('channel')}><option value="">Tous</option>{Object.entries(CHANNELS).map(([k, l]) => <option key={k} value={k}>{l}</option>)}</Select>
      </div>
      <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucune commande" text="Aucune commande ne correspond à vos critères." action={can('orders.manage') && <LinkButton to="/app/orders/new">Créer une commande</LinkButton>} />}>
        {(d) => (<>
          <Table rows={d.data} onRow={(o) => nav(`/app/orders/${o.id}`)} columns={[
            { label: 'Référence', render: (o) => <strong>{o.reference}</strong> },
            { label: 'Client', render: (o) => <span>{o.customer_name}<br /><span className="muted sm">{o.customer_phone}</span></span> },
            { label: 'Canal', render: (o) => CHANNELS[o.channel] || o.channel },
            { label: 'Montant', render: (o) => money(o.amount_due) },
            { label: 'Confirmation', render: (o) => <StatusBadge map={CONFIRMATION} value={o.confirmation_status} /> },
            { label: 'Livraison', render: (o) => <StatusBadge map={DELIVERY} value={o.delivery_status} /> },
            { label: 'Risque', render: (o) => <StatusBadge map={RISK} value={o.risk_level} /> },
            { label: 'Créée', render: (o) => dateTime(o.created_at) },
          ]} />
          <Pager page={d.current_page} last={d.last_page} onChange={(p) => setF({ ...f, page: p })} />
        </>)}
      </Async>
    </>
  );
}
