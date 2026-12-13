import { useState } from 'react';
import { Link, useLocation, useParams } from 'react-router-dom';
import { Phone } from 'lucide-react';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Button, Card, LinkButton, Notice, PageHeader, StatusBadge, Select, Badge } from '../../components/ui';
import { CONFIRMATION, DELIVERY, RISK, CHANNELS, AVAILABILITY, FAILURE } from '../../labels';
import { money, dateTime } from '../../format';
import { useAuth } from '../../auth';

export default function OrderDetail() {
  const { id } = useParams();
  const loc = useLocation();
  const { can, hasFeature } = useAuth();
  const q = useFetch(`/orders/${id}`);
  const couriers = useFetch(can('deliveries.manage') && hasFeature('couriers') ? '/couriers' : null);
  const [busy, setBusy] = useState(null);
  const [msg, setMsg] = useState({ tone: 'green', text: loc.state?.warning || null });
  const [courierId, setCourierId] = useState('');
  const [confirmCancel, setConfirmCancel] = useState(false);

  const act = async (key, path, body = {}) => {
    setBusy(key); setMsg({ text: null });
    try { await api.post(`/orders/${id}/${path}`, body); setMsg({ tone: 'green', text: 'Action effectuée.' }); q.reload(); }
    catch (e) { setMsg({ tone: 'red', text: errMsg(e) }); } finally { setBusy(null); setConfirmCancel(false); }
  };

  return (
    <Async q={q}>{(o) => {
      const closed = ['cancelled'].includes(o.confirmation_status);
      const canConfirm = ['pending', 'message_sent', 'awaiting_reply', 'to_verify', 'expired'].includes(o.confirmation_status);
      const manage = can('orders.manage');
      return (
        <>
          <PageHeader title={o.reference} subtitle={`${CHANNELS[o.channel] || o.channel} · créée le ${dateTime(o.created_at)}`}
            actions={manage && !closed && !['out_for_delivery', 'delivered'].includes(o.delivery_status) && <LinkButton to={`/app/orders/${o.id}/edit`} variant="outline">Modifier</LinkButton>} />
          {msg.text && <Notice tone={msg.tone || 'orange'}>{msg.text}</Notice>}
          <div className="grid g3 stack-m">
            <Card><h3>Statuts</h3><p className="muted sm">Confirmation de la commande</p><StatusBadge map={CONFIRMATION} value={o.confirmation_status} />
              <p className="muted sm mt">Livraison</p><StatusBadge map={DELIVERY} value={o.delivery_status} />
              <p className="muted sm mt">Une commande confirmée n’est pas une livraison réussie.</p></Card>
            <Card><div className="row between"><h3>Analyse du risque</h3><StatusBadge map={RISK} value={o.risk_level} /></div>
              {(o.risk_reasons || []).length === 0 ? <p className="muted sm">Aucun point d’attention.</p> : <ul className="sm" style={{ paddingLeft: '1.1rem' }}>{o.risk_reasons.map((r) => <li key={r.code}>{r.label}{r.points ? <span className="muted"> (+{r.points})</span> : null}</li>)}</ul>}
              <p className="muted sm">Aide à la décision : c’est vous qui validez.</p></Card>
            <Card><h3>Client</h3><p><strong>{o.customer_name}</strong></p>
              <a className="btn btn-outline" href={`tel:${o.customer_phone}`}><Phone size={16} aria-hidden="true" /> {o.customer_phone}</a>
              <p className="sm mt">Quartier : {o.district || <em className="muted">—</em>}<br />Repère : {o.landmark || <em className="muted">—</em>}<br />Adresse : {o.address || '—'}<br />Disponibilité : {AVAILABILITY[o.availability] || '—'}</p></Card>
          </div>
          <Card className="mt"><h3>Produits</h3>
            {o.items.map((i) => <div key={i.id} className="row between sm"><span>{i.name} × {i.quantity}</span><span>{money(i.line_total)}</span></div>)}
            <hr style={{ border: 0, borderTop: '1px solid var(--line)' }} /><div className="row between sm"><span>Livraison</span><span>{money(o.delivery_fee)}</span></div>
            <div className="row between"><strong>À payer</strong><strong>{money(o.amount_due)}</strong></div>
            {o.notes && <p className="muted sm mt">Observations : {o.notes}</p>}</Card>

          {manage && !closed && (
            <Card className="mt"><h3>Actions</h3><div className="row">
              {canConfirm && hasFeature('confirmation') && <Button loading={busy === 'sc'} onClick={() => act('sc', 'start-confirmation')}>Lancer / relancer la confirmation</Button>}
              {canConfirm && <Button variant="success" loading={busy === 'v'} onClick={() => act('v', 'validate', { note: 'Validation manuelle' })}>Valider manuellement</Button>}
              {o.confirmation_status === 'confirmed' && o.delivery_status === 'not_prepared' && <Button variant="outline" loading={busy === 'r'} onClick={() => act('r', 'ready')}>Marquer prête</Button>}
              {!['out_for_delivery', 'delivered'].includes(o.delivery_status) && (confirmCancel
                ? <><Button variant="danger" loading={busy === 'c'} onClick={() => act('c', 'cancel', { note: 'Annulée par le vendeur' })}>Confirmer l’annulation</Button><Button variant="ghost" onClick={() => setConfirmCancel(false)}>Non</Button></>
                : <Button variant="danger" onClick={() => setConfirmCancel(true)}>Annuler la commande</Button>)}
            </div>
              {o.confirmation_status === 'confirmed' && can('deliveries.manage') && ['not_prepared', 'ready', 'assigned', 'failed', 'returned'].includes(o.delivery_status) && (
                hasFeature('couriers') ? (
                  <div className="row mt" style={{ alignItems: 'end' }}><div style={{ minWidth: 220 }}><Select id="cr" label="Attribuer à un livreur" value={courierId} onChange={(e) => setCourierId(e.target.value)}><option value="">Choisir…</option>{(couriers.data || []).filter((c) => c.is_active).map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}</Select></div>
                    <Button disabled={!courierId} loading={busy === 'a'} onClick={() => act('a', 'assign', { courier_id: Number(courierId) })} style={{ marginBottom: '.8rem' }}>Attribuer</Button></div>
                ) : <p className="muted sm mt">La gestion des livreurs est disponible à partir de l’offre Business. <Link to="/app/subscription">Voir les offres</Link></p>)}
            </Card>)}

          <div className="grid g2 stack-m mt">
            <Card><h3>Historique</h3><ul className="timeline">{o.histories.map((h) => (
              <li key={h.id}><strong>{h.type === 'edit' ? 'Modification' : h.type === 'confirmation' ? 'Confirmation' : 'Livraison'}</strong>
                {h.to_status && <> → {(h.type === 'confirmation' ? CONFIRMATION : DELIVERY)[h.to_status]?.[0] || h.to_status}</>}
                <div className="muted sm">{dateTime(h.created_at)}{h.user ? ` · ${h.user.name}` : ' · automatique'}{h.note ? ` · ${h.note}` : ''}</div></li>))}</ul></Card>
            <Card><h3>Livraison</h3>
              {o.delivery ? (<><p>Livreur : <strong>{o.courier?.name}</strong> <Badge tone="blue">{DELIVERY[o.delivery_status]?.[0]}</Badge></p>
                {o.delivery.failure_reason && <p className="sm">Motif d’échec : {FAILURE[o.delivery.failure_reason]}</p>}
                <ul className="timeline">{o.delivery.events.map((e) => <li key={e.id}>{e.type}<div className="muted sm">{dateTime(e.created_at)}{e.note ? ` · ${e.note}` : ''}</div></li>)}</ul></>) : <p className="muted">Pas encore attribuée.</p>}
              <LinkButton variant="outline" to="/app/conversations" className="mt">Voir les conversations</LinkButton></Card>
          </div>
        </>); }}</Async>
  );
}
