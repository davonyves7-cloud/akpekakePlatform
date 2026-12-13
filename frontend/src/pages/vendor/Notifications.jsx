import api from '../../api';
import useFetch from '../../useFetch';
import { Async, Button, Card, Empty, PageHeader } from '../../components/ui';
import { dateTime } from '../../format';

export default function Notifications() {
  const q = useFetch('/notifications');
  const read = async () => { await api.post('/notifications/read'); q.reload(); };
  return (<><PageHeader title="Notifications" actions={<Button variant="outline" onClick={read}>Tout marquer comme lu</Button>} />
    <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucune notification" />}>{(d) => (<div className="stack">{d.data.map((n) => (
      <Card key={n.id} style={{ borderLeft: n.read_at ? undefined : '4px solid var(--orange)' }}><strong>{n.title}</strong><p className="muted sm">{n.body}</p><span className="muted sm">{dateTime(n.created_at)}</span></Card>))}</div>)}</Async></>);
}
