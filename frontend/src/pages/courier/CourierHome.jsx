import { Link } from 'react-router-dom';
import { MapPin } from 'lucide-react';
import useFetch from '../../useFetch';
import { Async, Badge, Card, Empty, PageHeader, StatusBadge } from '../../components/ui';
import { DELIVERY } from '../../labels';
import { money } from '../../format';
import { useAuth } from '../../auth';

export default function CourierHome() {
  const { user } = useAuth();
  const stats = useFetch('/courier/stats');
  const q = useFetch('/courier/deliveries', { scope: 'active' });
  return (
    <>
      <PageHeader title={`Bonjour ${user.name.split(' ')[0]}`} subtitle="Vos livraisons du jour" />
      <Async q={stats}>{(s) => (<div className="grid g3"><Card className="kpi"><div className="l">À livrer</div><div className="v">{s.active}</div></Card><Card className="kpi"><div className="l">Livrées aujourd’hui</div><div className="v" style={{ color: 'var(--green)' }}>{s.delivered_today}</div></Card><Card className="kpi"><div className="l">Échecs aujourd’hui</div><div className="v" style={{ color: 'var(--red)' }}>{s.failed_today}</div></Card></div>)}</Async>
      <h2 className="mt">Livraisons attribuées</h2>
      <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucune livraison pour le moment" text="Votre vendeur vous attribuera des commandes confirmées." />}>{(d) => (
        <div className="stack">{d.data.map((x) => (
          <Link key={x.id} to={`/livreur/livraison/${x.id}`} className="card" style={{ textDecoration: 'none', color: 'inherit' }}>
            <div className="row between"><strong>{x.order.customer_name}</strong><StatusBadge map={DELIVERY} value={x.status} /></div>
            <p className="muted sm"><MapPin size={14} aria-hidden="true" /> {x.order.district || 'Quartier non précisé'} · {x.order.landmark || 'sans repère'}</p>
            <Badge tone="blue">{money(x.order.amount_due)} à encaisser</Badge></Link>))}</div>)}</Async>
    </>
  );
}
