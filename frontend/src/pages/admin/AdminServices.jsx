import useFetch from '../../useFetch';
import { Async, Badge, Card, Notice, PageHeader } from '../../components/ui';

export default function AdminServices() {
  const q = useFetch('/admin/services');
  return (<><PageHeader title="Services externes" subtitle="État de configuration (les secrets ne sont jamais affichés)" />
    <Notice tone="blue">Les valeurs se règlent dans le fichier <code>.env</code> du backend. Voir <code>docs/SERVICES_EXTERNES.md</code>.</Notice>
    <Async q={q}>{(d) => <div className="stack">{d.map((s) => <Card key={s.key}><div className="row between"><strong>{s.label}</strong><Badge tone={s.configured ? 'green' : 'orange'}>{s.configured ? 'Configuré' : 'À configurer'}</Badge></div></Card>)}</div>}</Async></>);
}
