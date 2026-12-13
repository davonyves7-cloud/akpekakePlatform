import useFetch from '../../useFetch';
import { Async, Card, Notice, PageHeader } from '../../components/ui';
import { money } from '../../format';

export default function AdminDashboard() {
  const q = useFetch('/admin/stats');
  const sv = useFetch('/admin/services');
  const k = (l, v) => <Card className="kpi" key={l}><div className="l">{l}</div><div className="v">{v}</div></Card>;
  return (<><PageHeader title="Vue générale" subtitle="Indicateurs globaux (aucun accès au contenu privé des vendeurs)" />
    <Async q={q}>{(d) => <div className="grid g4">{[k('Boutiques', d.businesses), k('Boutiques actives', d.active_businesses), k('Suspendues', d.suspended_businesses), k('Abonnements payants actifs', d.paid_subscriptions), k('Commandes (total)', d.orders_total), k('Revenus encaissés', money(d.revenue_xof)), k('Paiements en attente', d.pending_payments)]}</div>}</Async>
    <Async q={sv}>{(s) => s.some((x) => !x.configured) && <Notice tone="orange"><br />{s.filter((x) => !x.configured).length} service(s) externe(s) non configuré(s) — voir « Services ».</Notice>}</Async></>);
}
