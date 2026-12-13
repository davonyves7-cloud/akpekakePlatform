import useFetch from '../../useFetch';
import { Async, Badge, Card, Notice, PageHeader } from '../../components/ui';

export default function AdminServices() {
  const q = useFetch('/admin/services');
  return (<><PageHeader title="Services externes" subtitle="État de configuration (les secrets ne sont jamais affichés)" />
    <Notice tone="blue">Les paramètres des services se règlent côté serveur dans le fichier <code>.env</code>. Cette page ne reçoit ni n’affiche de secret. Voir <code>docs/SERVICES_EXTERNES.md</code>.</Notice>
    <Async q={q}>{(d) => <div className="stack">{d.map((s) => <Card key={s.key}>
      <div className="row between"><strong>{s.label}</strong><Badge tone={s.configured ? 'green' : 'orange'}>{s.configured ? 'Configuré' : s.message ? 'Indisponible' : 'À configurer'}</Badge></div>
      {s.message && <p className="muted sm mt">{s.message}</p>}
    </Card>)}</div>}</Async></>);
}
