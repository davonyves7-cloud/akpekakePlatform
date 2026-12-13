import { useState } from 'react';
import { Link } from 'react-router-dom';
import { ResponsiveContainer, BarChart, Bar, XAxis, YAxis, Tooltip, Legend, CartesianGrid } from 'recharts';
import useFetch from '../../useFetch';
import { Async, Card, PageHeader, Badge, StatusBadge, Notice, LinkButton } from '../../components/ui';
import { RISK, CONFIRMATION } from '../../labels';
import { money, pct, dateShort } from '../../format';
import { useAuth } from '../../auth';

const PERIODS = [['today', 'Jour'], ['7d', 'Semaine'], ['30d', 'Mois']];
const Kpi = ({ l, v, tone }) => <Card className="kpi"><div className="l">{l}</div><div className="v" style={tone ? { color: `var(--${tone})` } : null}>{v}</div></Card>;

export default function Dashboard() {
  const [period, setPeriod] = useState('7d');
  const q = useFetch('/dashboard', { period });
  const { can } = useAuth();
  return (
    <>
      <PageHeader title="Tableau de bord" actions={can('orders.manage') && <LinkButton to="/app/orders/new" variant="success">+ Nouvelle commande</LinkButton>} />
      <div className="tabs" role="tablist">{PERIODS.map(([k, l]) => <button key={k} role="tab" aria-selected={period === k} className={`tab ${period === k ? 'on' : ''}`} onClick={() => setPeriod(k)}>{l}</button>)}</div>
      <Async q={q}>{(d) => { const m = d.measured; return (
        <>
          <div className="grid g4">
            <Kpi l="Commandes (aujourd’hui)" v={m.orders_today} /><Kpi l="En attente" v={m.pending} /><Kpi l="Confirmées" v={m.confirmed} tone="green" /><Kpi l="À vérifier" v={m.to_verify} tone="orange" />
            <Kpi l="Annulées" v={m.cancelled} tone="red" /><Kpi l="En livraison" v={m.out_for_delivery} /><Kpi l="Livrées" v={m.delivered} tone="green" /><Kpi l="Échecs de livraison" v={m.failed} tone="red" />
            <Kpi l="Taux de confirmation" v={pct(m.confirmation_rate)} /><Kpi l="Livraisons réussies" v={pct(m.delivery_success_rate)} />
            <Card className="kpi"><div className="row between"><span className="l">Commandes récupérées</span><Badge tone="green">Mesuré</Badge></div><div className="v">{m.recovered_orders}</div><div className="l">{money(m.recovered_amount)} confirmés après relance</div></Card>
            <Card className="kpi"><div className="row between"><span className="l">Pertes évitées</span><Badge tone="orange">Estimation</Badge></div><div className="v">{money(d.estimates.avoided_losses_xof)}</div><div className="l">{d.estimates.assumption}</div></Card>
          </div>
          <Card className="mt"><h2>Commandes par jour</h2>
            <div style={{ width: '100%', height: 260 }}><ResponsiveContainer>
              <BarChart data={d.series.map((s) => ({ ...s, day: dateShort(s.date) }))}>
                <CartesianGrid strokeDasharray="3 3" stroke="#E3DFD6" /><XAxis dataKey="day" fontSize={12} /><YAxis allowDecimals={false} fontSize={12} width={28} /><Tooltip /><Legend />
                <Bar dataKey="orders" name="Créées" fill="#0F2A4A" /><Bar dataKey="confirmed" name="Confirmées" fill="#177A4C" /><Bar dataKey="failed" name="Échecs" fill="#B42318" />
              </BarChart></ResponsiveContainer></div></Card>
          <Card className="mt"><h2>À vérifier maintenant</h2>
            {d.to_verify_list.length === 0 ? <p className="muted">Aucune commande à risque en attente.</p> : (
              <div className="stack">{d.to_verify_list.map((o) => (
                <Link key={o.id} to={`/app/orders/${o.id}`} className="row between" style={{ textDecoration: 'none', color: 'inherit' }}>
                  <span><strong>{o.reference}</strong> · {o.customer_name}</span><span className="row"><StatusBadge map={CONFIRMATION} value={o.confirmation_status} /><StatusBadge map={RISK} value={o.risk_level} /></span>
                </Link>))}</div>)}
          </Card>
          {m.orders_total === 0 && <Notice tone="blue">Aucune commande sur cette période. Créez votre première commande pour voir vos statistiques.</Notice>}
        </>); }}</Async>
    </>
  );
}
