import { useState } from 'react';
import { ResponsiveContainer, BarChart, Bar, XAxis, YAxis, Tooltip, CartesianGrid } from 'recharts';
import useFetch from '../../useFetch';
import { Async, Card, PageHeader, Table, Empty } from '../../components/ui';
import { CHANNELS, CONFIRMATION, FAILURE, RISK } from '../../labels';
import { money } from '../../format';

const toRows = (obj, map) => Object.entries(obj || {}).map(([k, n]) => ({ name: (typeof map?.[k] === 'string' ? map[k] : map?.[k]?.[0]) || k, n }));
const Chart = ({ title, rows, color = '#0F2A4A' }) => (
  <Card><h2>{title}</h2>{rows.length === 0 ? <p className="muted">Aucune donnée sur la période.</p> : (
    <div style={{ width: '100%', height: 220 }}><ResponsiveContainer><BarChart data={rows} layout="vertical" margin={{ left: 20 }}><CartesianGrid strokeDasharray="3 3" stroke="#E3DFD6" /><XAxis type="number" allowDecimals={false} fontSize={12} /><YAxis type="category" dataKey="name" width={110} fontSize={12} /><Tooltip /><Bar dataKey="n" name="Commandes" fill={color} /></BarChart></ResponsiveContainer></div>)}</Card>
);

export default function Reports() {
  const [period, setPeriod] = useState('30d');
  const q = useFetch('/reports', { period });
  return (
    <>
      <PageHeader title="Rapports et statistiques" />
      <div className="tabs">{[['today', 'Jour'], ['7d', 'Semaine'], ['30d', 'Mois']].map(([k, l]) => <button key={k} className={`tab ${period === k ? 'on' : ''}`} onClick={() => setPeriod(k)}>{l}</button>)}</div>
      <Async q={q}>{(d) => (
        <>
          <div className="grid g2 stack-m"><Chart title="Commandes par canal" rows={toRows(d.by_channel, CHANNELS)} /><Chart title="Commandes par statut de confirmation" rows={toRows(d.by_confirmation, CONFIRMATION)} color="#177A4C" />
            <Chart title="Niveaux de risque" rows={toRows(d.by_risk, RISK)} color="#B54708" /><Chart title="Échecs de livraison par motif" rows={toRows(d.failures_by_reason, FAILURE)} color="#B42318" /></div>
          <Card className="mt"><h2>Produits les plus vendus</h2>
            {d.top_products.length === 0 ? <Empty title="Aucune vente sur la période" /> : <Table rowKey="name" rows={d.top_products} columns={[{ label: 'Produit', key: 'name' }, { label: 'Quantité', key: 'qty' }, { label: 'Chiffre', render: (p) => money(p.revenue) }]} />}</Card>
        </>)}</Async>
    </>
  );
}
