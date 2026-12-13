import { useState } from 'react';
import { Link } from 'react-router-dom';
import api, { errMsg, fieldErrors } from '../../api';
import useFetch from '../../useFetch';
import { Badge, Button, Card, Empty, Input, Loading, Modal, Notice, Select } from '../../components/ui';
import { FAILURE } from '../../labels';
import { dateTime, money } from '../../format';
import './VendorFeatureHeader.css';
import './Couriers.css';

function ScreenHeader() {
  return (
    <header className="feature-header">
      <Link to="/app">‹ Accueil</Link>
      <h1>Livreurs</h1>
    </header>
  );
}

function FetchContent({ q, empty, children }) {
  if (q.loading && !q.data) return <Loading label="Chargement en cours…" />;
  if (q.error) {
    return (
      <div>
        <Notice tone="red">Erreur de chargement. Réessayer.</Notice>
        <p className="muted sm">{q.error}</p>
        <Button variant="outline" onClick={q.reload}>Réessayer</Button>
      </div>
    );
  }
  if (!q.data || q.data.length === 0) return empty;
  return children(q.data);
}

function LoadPanel({ couriers, incidents }) {
  const loading = couriers.loading || incidents.loading;
  const error = couriers.error || incidents.error;
  const noResults = couriers.data?.length === 0 && incidents.data?.length === 0;

  return (
    <Card className="courier-load-panel">
      <h2>Chargement</h2>
      {loading ? (
        <div className="load-progress" role="status" aria-live="polite">
          <progress aria-label="Chargement en cours" />
          <span className="muted sm">Chargement en cours…</span>
        </div>
      ) : error ? (
        <>
          <Notice tone="red">Erreur de chargement. Réessayer.</Notice>
          <div className="row">
            {couriers.error && <Button variant="outline" onClick={couriers.reload}>Réessayer la liste</Button>}
            {incidents.error && <Button variant="outline" onClick={incidents.reload}>Réessayer les incidents</Button>}
          </div>
        </>
      ) : noResults ? (
        <p className="muted sm">Aucun résultat.</p>
      ) : (
        <p className="muted sm">Chargement terminé.</p>
      )}
    </Card>
  );
}

function CourierForm({ onClose, onSaved }) {
  const [form, setForm] = useState({ name: '', phone: '', email: '', password: '' });
  const [state, setState] = useState({ loading: false, error: null, fields: {} });
  const set = (key) => (event) => setForm((current) => ({ ...current, [key]: event.target.value }));
  const error = (key) => state.fields[key]?.[0];

  const submit = async (event) => {
    event.preventDefault();
    setState({ loading: true, error: null, fields: {} });
    try {
      await api.post('/couriers', form);
      onSaved();
    } catch (requestError) {
      setState({ loading: false, error: errMsg(requestError), fields: fieldErrors(requestError) });
    }
  };

  return (
    <Modal title="Ajouter un livreur" onClose={onClose}>
      <form onSubmit={submit} noValidate>
        {state.error && <Notice tone="red">{state.error}</Notice>}
        <Input id="courier-name" label="Nom complet *" autoComplete="name" value={form.name} onChange={set('name')} error={error('name')} required />
        <Input
          id="courier-phone"
          label="Numéro de téléphone *"
          type="tel"
          inputMode="tel"
          autoComplete="tel"
          value={form.phone}
          onChange={set('phone')}
          error={error('phone')}
          hint="Un numéro local ou international valide est accepté."
          required
        />
        <Input id="courier-email" label="Email du compte livreur *" type="email" autoComplete="email" value={form.email} onChange={set('email')} error={error('email')} required />
        <Input
          id="courier-password"
          label="Mot de passe initial *"
          type="password"
          autoComplete="new-password"
          minLength={8}
          value={form.password}
          onChange={set('password')}
          error={error('password')}
          hint="Ce compte permet au livreur d’accéder uniquement à ses affectations."
          required
        />
        <div className="row courier-form-actions">
          <Button type="button" variant="ghost" onClick={onClose}>Annuler</Button>
          <Button type="submit" loading={state.loading}>Enregistrer le livreur</Button>
        </div>
      </form>
    </Modal>
  );
}

function AssignmentModal({ courier, couriers, onClose, onSaved }) {
  const orders = useFetch('/couriers/assignable-orders');
  const activeCouriers = couriers.filter((item) => item.is_active);
  const [orderId, setOrderId] = useState('');
  const [courierId, setCourierId] = useState(String(courier.id));
  const [state, setState] = useState({ loading: false, error: null });
  const order = orders.data?.find((item) => String(item.id) === orderId);

  const submit = async (event) => {
    event.preventDefault();
    setState({ loading: true, error: null });
    try {
      await api.post(`/orders/${orderId}/assign`, { courier_id: Number(courierId) });
      onSaved();
    } catch (error) {
      setState({ loading: false, error: errMsg(error) });
    }
  };

  return (
    <Modal title="Attribuer une livraison" onClose={onClose}>
      {state.error && <Notice tone="red">{state.error}</Notice>}
      <FetchContent q={orders} empty={<Empty title="Aucune commande à attribuer" text="Les commandes confirmées disponibles apparaîtront ici." />}>
        {(items) => (
          <form onSubmit={submit}>
            <Select id="assign-order" label="Commande à livrer" value={orderId} onChange={(event) => setOrderId(event.target.value)} required>
              <option value="">Choisir une commande…</option>
              {items.map((item) => (
                <option key={item.id} value={item.id}>
                  {item.reference} — {item.customer_name} · {item.delivery_status}
                </option>
              ))}
            </Select>
            {order && (
              <div className="assignment-order">
                <strong>{order.customer_name} · {order.reference}</strong>
                <span>{order.customer_phone}</span>
                <span>{[order.district, order.landmark, order.address].filter(Boolean).join(' · ') || 'Adresse non renseignée'}</span>
                <strong>À encaisser : {money(order.amount_due)}</strong>
              </div>
            )}
            <Select id="assign-courier" label="Livreur" value={courierId} onChange={(event) => setCourierId(event.target.value)} required>
              {activeCouriers.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}
            </Select>
            <div className="row courier-form-actions">
              <Button type="button" variant="ghost" onClick={onClose}>Annuler</Button>
              <Button type="submit" loading={state.loading} disabled={!orderId || !courierId}>Confirmer l’attribution</Button>
            </div>
          </form>
        )}
      </FetchContent>
    </Modal>
  );
}

function IncidentCard({ incident, busy, onResolve }) {
  const resolved = incident.incident_resolved;

  return (
    <article className="incident-item">
      <div className="row between">
        <strong>{incident.order?.reference || 'Commande'}</strong>
        <Badge tone={resolved ? 'green' : 'orange'}>{resolved ? 'Traité' : 'À traiter'}</Badge>
      </div>
      <p className="muted sm">Livreur : {incident.courier?.name || '—'} · Client : {incident.order?.customer_name || '—'}</p>
      <p><strong>{FAILURE[incident.failure_reason] || 'Incident'}</strong></p>
      <p className="muted sm">{incident.comment || 'Aucune description.'}</p>
      <div className="row between">
        <span className="muted sm">{dateTime(incident.incident_at || incident.created_at)}</span>
        {!resolved && <Button variant="outline" loading={busy === incident.id} onClick={() => onResolve(incident)}>Marquer comme traité</Button>}
      </div>
    </article>
  );
}

export default function Couriers() {
  const couriersQuery = useFetch('/couriers');
  const incidentsQuery = useFetch('/couriers/incidents');
  const [adding, setAdding] = useState(false);
  const [assigning, setAssigning] = useState(null);
  const [busyCourier, setBusyCourier] = useState(null);
  const [busyIncident, setBusyIncident] = useState(null);
  const [notice, setNotice] = useState(null);

  const saveCourier = () => {
    setAdding(false);
    couriersQuery.reload();
  };

  const assignSaved = () => {
    setAssigning(null);
    setNotice({ tone: 'green', text: 'Livraison attribuée.' });
    couriersQuery.reload();
  };

  const toggleCourier = async (courier) => {
    const enable = !courier.is_active;
    if (!enable && !window.confirm(`Désactiver ${courier.name} ? Ses affectations et son historique seront conservés.`)) return;
    setBusyCourier(courier.id);
    setNotice(null);
    try {
      await api.put(`/couriers/${courier.id}`, { is_active: enable });
      setNotice({ tone: 'green', text: enable ? 'Livreur réactivé.' : 'Livreur désactivé.' });
      couriersQuery.reload();
    } catch (error) {
      setNotice({ tone: 'red', text: errMsg(error) });
    } finally {
      setBusyCourier(null);
    }
  };

  const resolveIncident = async (incident) => {
    setBusyIncident(incident.id);
    setNotice(null);
    try {
      await api.post(`/deliveries/${incident.id}/resolve-incident`);
      setNotice({ tone: 'green', text: 'Incident traité.' });
      incidentsQuery.reload();
    } catch (error) {
      setNotice({ tone: 'red', text: errMsg(error) });
    } finally {
      setBusyIncident(null);
    }
  };

  return (
    <>
      <ScreenHeader />
      {notice && <Notice tone={notice.tone}>{notice.text}</Notice>}

      <section className="courier-section">
        <FetchContent
          q={couriersQuery}
          empty={<Empty title="Aucun livreur" text="Ajoutez un livreur pour lui attribuer des commandes confirmées." />}
        >
          {(items) => (
            <div className="courier-grid">
              {items.map((courier) => (
                <Card className="courier-card" key={courier.id}>
                  <div className="courier-card-head">
                    <div className="courier-details">
                      <h2>{courier.name}</h2>
                      <p className="muted sm">{courier.phone || 'Téléphone non renseigné'}</p>
                      <p className="muted sm">{courier.active_deliveries} livraison(s) en cours</p>
                    </div>
                    <Badge tone={courier.is_active ? 'green' : 'gray'}>{courier.is_active ? 'Actif' : 'Désactivé'}</Badge>
                  </div>
                  <div className="courier-actions">
                    <Button variant="outline" disabled={!courier.is_active} onClick={() => setAssigning(courier)}>Attribuer</Button>
                    <Button
                      variant={courier.is_active ? 'danger' : 'outline'}
                      loading={busyCourier === courier.id}
                      onClick={() => toggleCourier(courier)}
                    >
                      {courier.is_active ? 'Désactiver' : 'Activer'}
                    </Button>
                  </div>
                </Card>
              ))}
            </div>
          )}
        </FetchContent>
        <Button variant="primary" className="btn-block courier-add-button" onClick={() => setAdding(true)}>+ Ajouter un livreur</Button>
      </section>

      <Card className="courier-incidents">
        <h2>Incidents</h2>
        <FetchContent
          q={incidentsQuery}
          empty={<Empty title="Aucun incident" text="Les absences, mauvaises adresses et refus apparaîtront ici." />}
        >
          {(items) => (
            <div className="incident-list">
              {items.map((incident) => (
                <IncidentCard key={incident.id} incident={incident} busy={busyIncident} onResolve={resolveIncident} />
              ))}
            </div>
          )}
        </FetchContent>
      </Card>

      <LoadPanel couriers={couriersQuery} incidents={incidentsQuery} />

      {adding && <CourierForm onClose={() => setAdding(false)} onSaved={saveCourier} />}
      {assigning && (
        <AssignmentModal
          courier={assigning}
          couriers={couriersQuery.data || []}
          onClose={() => setAssigning(null)}
          onSaved={assignSaved}
        />
      )}
    </>
  );
}
