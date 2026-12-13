import { useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Empty, Input, LinkButton, Modal, Notice, PageHeader, Pager, Select, Table, Textarea } from '../../components/ui';
import { dateTime } from '../../format';

const REASONS = [
  ['trial', 'Période d’essai'],
  ['promotion', 'Offre promotionnelle'],
  ['partnership', 'Partenariat'],
  ['complimentary', 'Accès offert'],
  ['other', 'Autre'],
];
const REASON_LABELS = Object.fromEntries(REASONS);
const EVENT_LABELS = { activated: 'Activation manuelle', changed: 'Forfait modifié', extended: 'Abonnement prolongé', deactivated: 'Abonnement désactivé' };
const STATUS = {
  active: ['Actif', 'green'],
  expired: ['Expiré', 'red'],
  pending: ['En attente', 'orange'],
  cancelled: ['Annulé', 'gray'],
};

function ManualActivationForm({ row, action, plans, onClose, onSaved }) {
  const activePlans = plans.filter((plan) => plan.is_active);
  const [form, setForm] = useState({
    plan_id: row.plan_id && activePlans.some((plan) => plan.id === row.plan_id) ? String(row.plan_id) : '',
    duration: '30',
    customDays: '30',
    reason: 'trial',
    reasonDetails: '',
    comment: '',
  });
  const [error, setError] = useState(null);
  const [saving, setSaving] = useState(false);
  const set = (key) => (event) => setForm((current) => ({ ...current, [key]: event.target.value }));
  const title = action === 'extend' ? 'Prolonger l’abonnement manuel' : action === 'change' ? 'Changer le forfait' : 'Activer manuellement';

  const submit = async (event) => {
    event.preventDefault();
    setError(null);
    setSaving(true);
    const body = {
      action,
      duration_days: Number(form.duration === 'custom' ? form.customDays : form.duration),
      reason: form.reason,
      reason_details: form.reason === 'other' ? form.reasonDetails : null,
      comment: form.comment || null,
    };
    if (action !== 'extend') body.plan_id = Number(form.plan_id);
    try {
      await api.post(`/admin/businesses/${row.business_id}/subscription-activation`, body);
      onSaved(action === 'extend' ? 'Abonnement prolongé.' : 'Forfait activé manuellement.');
    } catch (requestError) {
      setError(errMsg(requestError));
    } finally {
      setSaving(false);
    }
  };

  return (
    <Modal title={title} onClose={onClose}>
      <form onSubmit={submit}>
        <p className="muted">{row.business} · #{row.business_id}</p>
        {action === 'extend' ? (
          <p className="mt">Forfait actuel : <strong>{row.plan || '—'}</strong></p>
        ) : (
          <Select id="manual-plan" label="Forfait" value={form.plan_id} onChange={set('plan_id')} required>
            <option value="">Choisir un forfait…</option>
            {activePlans.map((plan) => <option key={plan.id} value={plan.id}>{plan.name}</option>)}
          </Select>
        )}
        <Select id="manual-duration" label="Durée" value={form.duration} onChange={set('duration')}>
          <option value="7">7 jours</option>
          <option value="30">30 jours</option>
          <option value="90">3 mois</option>
          <option value="180">6 mois</option>
          <option value="365">12 mois</option>
          <option value="custom">Durée personnalisée</option>
        </Select>
        {form.duration === 'custom' && (
          <Input id="manual-custom-days" label="Durée personnalisée (jours)" type="number" min="1" max="3650" value={form.customDays} onChange={set('customDays')} required />
        )}
        <Select id="manual-reason" label="Raison" value={form.reason} onChange={set('reason')}>
          {REASONS.map(([value, label]) => <option key={value} value={value}>{label}</option>)}
        </Select>
        {form.reason === 'other' && (
          <Input id="manual-reason-details" label="Préciser la raison" value={form.reasonDetails} onChange={set('reasonDetails')} maxLength="160" required />
        )}
        <Textarea id="manual-comment" label="Commentaire facultatif" value={form.comment} onChange={set('comment')} />
        {error && <Notice tone="red">{error}</Notice>}
        <Button type="submit" className="btn-block" loading={saving}>
          {action === 'extend' ? 'Confirmer la prolongation' : 'Confirmer l’activation'}
        </Button>
      </form>
    </Modal>
  );
}

function SubscriptionHistory({ row, onClose }) {
  const [page, setPage] = useState(1);
  const q = useFetch(`/admin/subscriptions/${row.business_id}/history`, { page });
  return (
    <Modal title={`Historique — ${row.business}`} onClose={onClose}>
      <Async q={q} isEmpty={(data) => data.data.length === 0} empty={<Empty title="Aucune activation enregistrée" />}>
        {(data) => (
          <>
            <Table rows={data.data} columns={[
              { label: 'Date', render: (event) => dateTime(event.created_at) },
              { label: 'Opération', render: (event) => EVENT_LABELS[event.action] || event.action },
              { label: 'Forfait', render: (event) => event.plan?.name || '—' },
              { label: 'Administrateur', render: (event) => event.admin?.name || '—' },
              { label: 'Période', render: (event) => `${dateTime(event.starts_at)} — ${event.ends_at ? dateTime(event.ends_at) : 'Sans fin'}` },
              { label: 'Raison', render: (event) => event.reason_details || REASON_LABELS[event.reason] || '—' },
              { label: 'Commentaire', render: (event) => event.comment || '—' },
            ]} />
            <Pager page={data.current_page} last={data.last_page} onChange={setPage} />
          </>
        )}
      </Async>
    </Modal>
  );
}

export default function AdminSubscriptions() {
  const [searchParams] = useSearchParams();
  const [filters, setFilters] = useState(() => ({
    status: '',
    q: searchParams.get('q') || '',
    plan_id: '',
    ends_from: '',
    ends_to: '',
    page: 1,
  }));
  const [activation, setActivation] = useState(null);
  const [history, setHistory] = useState(null);
  const [message, setMessage] = useState(null);
  const q = useFetch('/admin/subscriptions', filters);
  const plans = useFetch('/admin/plans');
  const activePlans = (plans.data || []).filter((plan) => plan.is_active);

  const saved = (text) => {
    setActivation(null);
    setMessage({ tone: 'green', text });
    q.reload();
  };

  const changeBusinessStatus = async (row) => {
    const status = row.business_status === 'active' ? 'suspended' : 'active';
    try {
      await api.put(`/admin/businesses/${row.business_id}/status`, { status });
      setMessage({ tone: 'green', text: status === 'active' ? 'Boutique réactivée.' : 'Boutique suspendue.' });
      q.reload();
    } catch (error) {
      setMessage({ tone: 'red', text: errMsg(error) });
    }
  };

  const deactivateSubscription = async (row) => {
    if (!window.confirm(`Désactiver l’abonnement de ${row.business} ?`)) return;
    try {
      await api.post(`/admin/businesses/${row.business_id}/subscription-activation`, { action: 'deactivate' });
      setMessage({ tone: 'green', text: 'Abonnement désactivé.' });
      q.reload();
    } catch (error) {
      setMessage({ tone: 'red', text: errMsg(error) });
    }
  };

  return (
    <>
      <PageHeader title="Gestion des abonnements" />
      {message && <Notice tone={message.tone}>{message.text}</Notice>}
      {plans.error && <Notice tone="red">Impossible de charger les forfaits : {plans.error}</Notice>}
      <div className="grid g3 stack-m">
        <Input
          id="subscription-search"
          label="Boutique, propriétaire ou identifiant"
          type="search"
          value={filters.q}
          onChange={(event) => setFilters({ ...filters, q: event.target.value, page: 1 })}
        />
        <Select id="subscription-plan-filter" label="Filtrer par forfait" value={filters.plan_id} onChange={(event) => setFilters({ ...filters, plan_id: event.target.value, page: 1 })}>
          <option value="">Tous les forfaits</option>
          {(plans.data || []).map((plan) => <option key={plan.id} value={plan.id}>{plan.name}</option>)}
        </Select>
        <div className="grid g2">
          <Input id="subscription-ends-from" label="Expiration à partir du" type="date" value={filters.ends_from} onChange={(event) => setFilters({ ...filters, ends_from: event.target.value, page: 1 })} />
          <Input id="subscription-ends-to" label="Expiration jusqu’au" type="date" value={filters.ends_to} onChange={(event) => setFilters({ ...filters, ends_to: event.target.value, page: 1 })} />
        </div>
      </div>
      <div className="tabs" aria-label="Filtres des abonnements">
        {[
          ['', 'Toutes les boutiques'],
          ['active', 'Abonnements actifs'],
          ['expired', 'Abonnements expirés'],
          ['pending', 'En attente de paiement'],
          ['manual', 'Activations manuelles'],
          ['paid', 'Abonnements payés'],
        ].map(([status, label]) => (
          <button key={status} className={`tab ${filters.status === status ? 'on' : ''}`} onClick={() => setFilters({ ...filters, status, page: 1 })}>
            {label}
          </button>
        ))}
      </div>
      <Notice tone="blue">Le statut du compte boutique est indépendant de l’abonnement. Une activation manuelle n’enregistre aucun paiement.</Notice>
      <Async q={q} isEmpty={(data) => data.data.length === 0} empty={<Empty title="Aucune boutique correspondante" />}>
        {(data) => (
          <>
            <Table rowKey="business_id" rows={data.data} columns={[
              { label: 'Boutique', render: (row) => <><strong>{row.business}</strong><div className="muted sm">#{row.business_id} · {row.business_slug}</div></> },
              { label: 'Propriétaire', render: (row) => <>{row.owner || '—'}<div className="muted sm">{row.owner_email}</div></> },
              { label: 'Forfait actuel', render: (row) => row.plan || '—' },
              { label: 'Compte boutique', render: (row) => <Badge tone={row.business_status === 'active' ? 'green' : 'red'}>{row.business_status === 'active' ? 'Actif' : 'Suspendu'}</Badge> },
              { label: 'Abonnement', render: (row) => { const [label, tone] = STATUS[row.subscription_status] || ['—', 'gray']; return <Badge tone={tone}>{label}</Badge>; } },
              { label: 'Type d’activation', render: (row) => ({ manual: 'Manuelle', paid: 'Payée', registration: 'Inscription', none: 'Aucun' }[row.activation_type] || row.activation_type) },
              { label: 'Début', render: (row) => dateTime(row.starts_at) },
              { label: 'Expiration', render: (row) => row.ends_at ? dateTime(row.ends_at) : row.plan ? 'Sans fin' : '—' },
              { label: 'Actions', render: (row) => (
                <div className="actions">
                  <Button variant="success" onClick={() => setActivation({ row, action: row.subscription_status === 'active' ? 'change' : 'activate' })}>
                    {row.subscription_status === 'active' ? 'Changer le forfait' : 'Activer manuellement'}
                  </Button>
                  {row.subscription_status === 'active' && row.activation_type === 'manual' && <Button variant="outline" onClick={() => setActivation({ row, action: 'extend' })}>Prolonger</Button>}
                  {row.subscription_status === 'active' && <Button variant="danger" onClick={() => deactivateSubscription(row)}>Désactiver l’abonnement</Button>}
                  <Button variant="outline" onClick={() => changeBusinessStatus(row)}>{row.business_status === 'active' ? 'Suspendre la boutique' : 'Réactiver la boutique'}</Button>
                  <Button variant="ghost" onClick={() => setHistory(row)}>Historique</Button>
                  <LinkButton variant="ghost" to={`/admin/paiements?business_id=${row.business_id}`}>Paiements</LinkButton>
                </div>
              ) },
            ]} />
            <Pager page={data.current_page} last={data.last_page} onChange={(page) => setFilters({ ...filters, page })} />
          </>
        )}
      </Async>
      {activation && activePlans.length > 0 && (
        <ManualActivationForm
          key={`${activation.row.business_id}-${activation.action}`}
          row={activation.row}
          action={activation.action}
          plans={activePlans}
          onClose={() => setActivation(null)}
          onSaved={saved}
        />
      )}
      {activation && activePlans.length === 0 && <Notice tone="red">Aucun forfait actif n’est disponible pour l’activation.</Notice>}
      {history && <SubscriptionHistory row={history} onClose={() => setHistory(null)} />}
    </>
  );
}
