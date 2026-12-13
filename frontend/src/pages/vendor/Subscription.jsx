import { useState } from 'react';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Card, Notice, PageHeader, StatusBadge, Table } from '../../components/ui';
import { PAYMENT } from '../../labels';
import { money, dateTime } from '../../format';

export default function Subscription() {
  const cur = useFetch('/subscription');
  const plans = useFetch('/plans');
  const [msg, setMsg] = useState(null);
  const [busy, setBusy] = useState(null);
  const pay = async (plan, provider) => {
    setBusy(plan.id + provider); setMsg(null);
    try { await api.post('/subscription/checkout', { plan_id: plan.id, provider }); } catch (e) { setMsg({ tone: 'orange', text: errMsg(e) }); } finally { setBusy(null); }
  };
  return (
    <>
      <PageHeader title="Mon abonnement" />
      {msg && <Notice tone={msg.tone}>{msg.text}</Notice>}
      <Async q={cur}>{(d) => (
        <>
          <Card><div className="row between"><div><h2>{d.subscription ? d.subscription.plan.name : 'Aucun abonnement actif'}</h2>
            <p className="muted">{d.subscription ? (d.subscription.ends_at ? `Valable jusqu’au ${dateTime(d.subscription.ends_at)}` : 'Sans date de fin') : 'Votre compte est en lecture seule.'}</p></div>
            <Badge tone={d.active ? 'green' : 'red'}>{d.active ? 'Actif' : 'Expiré'}</Badge></div></Card>
          <Notice tone="blue">{d.mobile_money_available ? 'Paiement Mobile Money disponible.' : 'Le paiement Mobile Money en ligne n’est pas encore activé. Après règlement convenu avec l’équipe ORDERPILOT, votre offre est activée manuellement.'}</Notice>
          <Async q={plans}>{(p) => (<div className="grid g4 stack-m mt">{p.map((pl) => (
            <Card key={pl.id}><h3>{pl.name}</h3><div className="kpi"><div className="v">{pl.price_xof ? money(pl.price_xof) : 'Gratuit'}</div></div>
              <p className="muted sm">{pl.max_orders_per_month ? `${pl.max_orders_per_month} commandes/mois` : 'Commandes illimitées'}</p>
              {pl.price_xof > 0 && <div className="stack"><Button variant="outline" loading={busy === pl.id + 'flooz'} onClick={() => pay(pl, 'flooz')}>Payer avec Flooz</Button><Button variant="outline" loading={busy === pl.id + 'tmoney'} onClick={() => pay(pl, 'tmoney')}>Payer avec TMoney</Button></div>}</Card>))}</div>)}</Async>
          <Card className="mt"><h2>Paiements</h2>{d.payments.length === 0 ? <p className="muted">Aucun paiement enregistré.</p> :
            <Table rows={d.payments} columns={[{ label: 'Date', render: (x) => dateTime(x.created_at) }, { label: 'Offre', render: (x) => x.plan?.name || '—' }, { label: 'Montant', render: (x) => money(x.amount) }, { label: 'Moyen', key: 'provider' }, { label: 'Statut', render: (x) => <StatusBadge map={PAYMENT} value={x.status} /> }]} />}</Card>
        </>)}</Async>
    </>
  );
}
