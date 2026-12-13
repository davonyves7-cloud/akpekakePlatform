import useFetch from '../../useFetch';
import { Async, Badge, Card, Notice, PageHeader } from '../../components/ui';

const K = ({ l, v, tone }) => <Card className="kpi"><div className="l">{l}</div><div className="v" style={tone ? { color: `var(--${tone})` } : null}>{v}</div></Card>;
export default function AdminMessages() {
  const q = useFetch('/admin/messages-overview');
  return (<><PageHeader title="Messages et automatisations" subtitle="Indicateurs techniques globaux" />
    <Notice tone="blue">Écran de pilotage : seulement des compteurs. Le contenu des conversations des vendeurs n’est jamais accessible à l’administration.</Notice>
    <Async q={q}>{(d) => (<>
      <div className="grid g4"><K l="Messages envoyés (confirmés par l’API)" v={d.messages.sent} tone="green" /><K l="Échecs d’envoi" v={d.messages.failed} tone="red" /><K l="Messages simulés" v={d.messages.simulated} /><K l="Scénarios actifs" v={d.active_scenarios} /></div>
      <Card className="mt"><h2>Webhooks WhatsApp</h2><div className="row"><Badge tone="green">Signatures valides : {d.webhooks.valid}</Badge><Badge tone="red">Signatures invalides : {d.webhooks.invalid}</Badge><Badge tone="orange">Erreurs de traitement : {d.webhooks.errors}</Badge></div></Card>
      <Card className="mt"><h2>Boutiques et WhatsApp</h2>{d.connections.length === 0 ? <p className="muted">Aucune boutique.</p> : d.connections.map((c, i) => <div key={i} className="row between sm" style={{ padding: '.35rem 0' }}><span>{c.business}</span><Badge tone={c.status === 'connected' ? 'green' : c.status === 'simulation' ? 'orange' : 'gray'}>{{ connected: 'Connecté', simulation: 'Simulation', disconnected: 'Déconnecté' }[c.status]}</Badge></div>)}</Card></>)}</Async></>);
}
