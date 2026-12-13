import { Link } from 'react-router-dom';
import useFetch from '../../useFetch';
import { Async, Card, Empty, PageHeader, StatusBadge } from '../../components/ui';
import { DELIVERY, FAILURE } from '../../labels';
import { dateTime } from '../../format';

export default function CourierHistory() {
  const q = useFetch('/courier/deliveries', { scope: 'history' });
  return (<><PageHeader title="Historique" />
    <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucune livraison terminée" />}>{(d) => (<div className="stack">{d.data.map((x) => (
      <Link key={x.id} to={`/livreur/livraison/${x.id}`} className="card" style={{ textDecoration: 'none', color: 'inherit' }}>
        <div className="row between"><strong>{x.order.reference} · {x.order.customer_name}</strong><StatusBadge map={DELIVERY} value={x.status} /></div>
        <span className="muted sm">{x.delivered_at ? dateTime(x.delivered_at) : FAILURE[x.failure_reason] || ''}</span></Link>))}</div>)}</Async></>);
}
