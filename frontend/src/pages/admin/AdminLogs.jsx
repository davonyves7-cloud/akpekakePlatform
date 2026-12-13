import { useState } from 'react';
import useFetch from '../../useFetch';
import { Async, PageHeader, Pager, Table } from '../../components/ui';
import { dateTime } from '../../format';

export default function AdminLogs() {
  const [page, setPage] = useState(1);
  const q = useFetch('/admin/logs', { page });
  return (<><PageHeader title="Journaux d’activité" subtitle="Connexions, actions sensibles, suspensions, paiements" />
    <Async q={q}>{(d) => (<><Table rows={d.data} columns={[{ label: 'Date', render: (l) => dateTime(l.created_at) }, { label: 'Action', render: (l) => <code>{l.action}</code> }, { label: 'Utilisateur', render: (l) => l.user?.email || '—' }, { label: 'Objet', render: (l) => (l.subject_type ? `${l.subject_type} #${l.subject_id}` : '—') }, { label: 'IP', render: (l) => l.ip || '—' }]} />
      <Pager page={d.current_page} last={d.last_page} onChange={setPage} /></>)}</Async></>);
}
