import { useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Button, Card, Input, Notice, PageHeader, Pager, Select, StatusBadge, Table } from '../../components/ui';
import { PAYMENT } from '../../labels';
import { money, dateTime } from '../../format';

export default function AdminPayments() {
  const [searchParams] = useSearchParams();
  const initialBusinessId = searchParams.get('business_id') || '';
  const [page, setPage] = useState(1);
  const [businessInput, setBusinessInput] = useState(initialBusinessId);
  const [businessId, setBusinessId] = useState(initialBusinessId);
  const q = useFetch('/admin/payments', { page, ...(businessId ? { business_id: businessId } : {}) });
  const biz = useFetch('/admin/businesses');
  const plans = useFetch('/admin/plans');
  const [f, setF] = useState({ business_id: '', plan_id: '', provider: 'manual', provider_ref: '', months: 1 });
  const [msg, setMsg] = useState(null);
  const submit = async (e) => {
    e.preventDefault(); setMsg(null);
    try { await api.post('/admin/payments', { ...f, business_id: Number(f.business_id), plan_id: Number(f.plan_id), months: Number(f.months) }); setMsg({ tone: 'green', text: 'Paiement enregistré et abonnement activé.' }); setF({ ...f, provider_ref: '' }); q.reload(); }
    catch (x) { setMsg({ tone: 'red', text: errMsg(x) }); }
  };
  const setStatus = async (p, status) => { try { await api.put(`/admin/payments/${p.id}`, { status }); q.reload(); } catch (x) { setMsg({ tone: 'red', text: errMsg(x) }); } };
  return (<><PageHeader title="Paiements" />{msg && <Notice tone={msg.tone}>{msg.text}</Notice>}
    <Card><h2>Enregistrer un paiement reçu</h2><p className="muted sm">À utiliser uniquement pour un paiement réellement reçu (espèces, virement, Mobile Money). Rien n’est simulé.</p>
      <form onSubmit={submit} className="grid g3 stack-m" style={{ alignItems: 'end' }}>
        <Select id="b" label="Boutique" value={f.business_id} onChange={(e) => setF({ ...f, business_id: e.target.value })} required><option value="">Choisir…</option>{(biz.data?.data || []).map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}</Select>
        <Select id="p" label="Offre" value={f.plan_id} onChange={(e) => setF({ ...f, plan_id: e.target.value })} required><option value="">Choisir…</option>{(plans.data || []).filter((p) => p.price_xof > 0).map((p) => <option key={p.id} value={p.id}>{p.name} — {money(p.price_xof)} / {p.duration_days} jours</option>)}</Select>
        <Select id="m" label="Moyen" value={f.provider} onChange={(e) => setF({ ...f, provider: e.target.value })}><option value="manual">Manuel / espèces</option><option value="flooz">Flooz</option><option value="tmoney">TMoney</option></Select>
        <Input id="r" label="Référence de la transaction" value={f.provider_ref} onChange={(e) => setF({ ...f, provider_ref: e.target.value })} required />
        <Input id="mo" label={`Nombre de périodes${f.plan_id ? ` (${plans.data?.find((p) => String(p.id) === String(f.plan_id))?.duration_days || 30} jours chacune)` : ''}`} type="number" min="1" max="24" value={f.months} onChange={(e) => setF({ ...f, months: e.target.value })} />
        <Button type="submit" style={{ marginBottom: '.8rem' }}>Enregistrer</Button></form></Card>
    <div className="row between mt">
      <h2>Historique</h2>
      <div className="row">
        <Input id="payment-business-filter" label="Filtrer par ID boutique" type="number" min="1" value={businessInput} onChange={(event) => setBusinessInput(event.target.value)} />
        <Button variant="outline" onClick={() => { setBusinessId(businessInput); setPage(1); }}>Filtrer</Button>
        {businessId && <Button variant="ghost" onClick={() => { setBusinessInput(''); setBusinessId(''); setPage(1); }}>Effacer</Button>}
      </div>
    </div>
    {businessId && <Notice tone="blue">Historique des paiements de la boutique #{businessId}.</Notice>}
    <Async q={q}>{(d) => (<><Table rows={d.data} columns={[{ label: 'Date', render: (p) => dateTime(p.created_at) }, { label: 'Boutique', key: 'business_name' }, { label: 'Offre', render: (p) => p.plan?.name }, { label: 'Montant', render: (p) => money(p.amount) }, { label: 'Moyen', key: 'provider' }, { label: 'Réf.', render: (p) => p.provider_ref || '—' },
      { label: 'Statut', render: (p) => <StatusBadge map={PAYMENT} value={p.status} /> }, { label: 'Actions', render: (p) => p.status === 'paid' ? <Button variant="outline" onClick={() => window.confirm('Marquer comme remboursé ?') && setStatus(p, 'refunded')}>Rembourser</Button> : p.status === 'pending' ? <Button variant="danger" onClick={() => setStatus(p, 'failed')}>Marquer échoué</Button> : '—' }]} />
      <Pager page={d.current_page} last={d.last_page} onChange={setPage} /></>)}</Async></>);
}
