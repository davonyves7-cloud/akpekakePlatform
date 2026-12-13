import { useState } from 'react';
import useFetch from '../../useFetch';
import { Async, Input, PageHeader, Pager, Select, Table } from '../../components/ui';
import { dateTime } from '../../format';

const TYPES = [
  ['', 'Tous les événements'],
  ['auth.', 'Connexions'],
  ['security.', 'Sécurité / accès refusés'],
  ['admin.business_', 'Comptes vendeurs'],
  ['admin.subscription_', 'Abonnements'],
  ['admin.payment_', 'Paiements'],
  ['admin.user_', 'Comptes utilisateurs'],
  ['automation.', 'Automatisations'],
];

export default function AdminLogs() {
  const [filters, setFilters] = useState({ page: 1, per_page: 30, q: '', type: '', date_from: '', date_to: '' });
  const q = useFetch('/admin/logs', filters);
  const update = (key) => (event) => setFilters({ ...filters, [key]: event.target.value, page: 1 });
  return (
    <>
      <PageHeader title="Journaux de sécurité" subtitle="Connexions, accès refusés, suspensions, paiements et actions sensibles." />
      <div className="grid g3 stack-m">
        <Input id="log-search" label="Recherche (action, utilisateur, boutique ou IP)" type="search" value={filters.q} onChange={update('q')} />
        <Select id="log-type" label="Type d’événement" value={filters.type} onChange={update('type')}>
          {TYPES.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
        </Select>
        <div className="grid g2">
          <Input id="log-date-from" label="Du" type="date" value={filters.date_from} onChange={update('date_from')} />
          <Input id="log-date-to" label="Au" type="date" value={filters.date_to} onChange={update('date_to')} />
        </div>
      </div>
      <Async q={q}>
        {(data) => (
          <>
            <Table rows={data.data} columns={[
              { label: 'Date', render: (log) => dateTime(log.created_at) },
              { label: 'Action', render: (log) => <code>{log.action}</code> },
              { label: 'Utilisateur', render: (log) => log.user?.email || '—' },
              { label: 'Objet', render: (log) => (log.subject_type ? `${log.subject_type} #${log.subject_id}` : '—') },
              { label: 'IP', render: (log) => log.ip || '—' },
            ]} />
            <Pager page={data.current_page} last={data.last_page} onChange={(page) => setFilters({ ...filters, page })} />
          </>
        )}
      </Async>
    </>
  );
}
