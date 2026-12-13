import { useState } from 'react';
import { useParams } from 'react-router-dom';
import { Phone, MapPin } from 'lucide-react';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Button, Card, Notice, PageHeader, StatusBadge, Textarea } from '../../components/ui';
import { DELIVERY, AVAILABILITY, FAILURE } from '../../labels';
import { money } from '../../format';

export default function CourierDelivery() {
  const { id } = useParams();
  const q = useFetch(`/courier/deliveries/${id}`);
  const [otp, setOtp] = useState('');
  const [comment, setComment] = useState('');
  const [consent, setConsent] = useState(false);
  const [msg, setMsg] = useState(null);
  const [busy, setBusy] = useState(null);
  const [failing, setFailing] = useState(false);

  const call = async (key, path, body) => {
    setBusy(key); setMsg(null);
    try { await api.post(`/courier/deliveries/${id}/${path}`, body); setMsg({ tone: 'green', text: 'Mise à jour enregistrée.' }); setFailing(false); q.reload(); }
    catch (e) { setMsg({ tone: 'red', text: errMsg(e) }); } finally { setBusy(null); }
  };

  return (
    <Async q={q}>{(d) => { const o = d.order; const open = ['assigned', 'out_for_delivery'].includes(d.status); return (
      <>
        <PageHeader title={o.reference} actions={<StatusBadge map={DELIVERY} value={d.status} />} />
        {msg && <Notice tone={msg.tone}>{msg.text}</Notice>}
        <Card><h2>{o.customer_name}</h2>
          <a className="btn btn-success btn-lg btn-block" href={`tel:${o.customer_phone}`}><Phone size={20} aria-hidden="true" /> Appeler {o.customer_phone}</a>
          <p className="mt"><strong>Quartier :</strong> {o.district || '—'}<br /><strong>Point de repère :</strong> {o.landmark || '—'}<br /><strong>Adresse :</strong> {o.address || '—'}<br /><strong>Disponibilité :</strong> {AVAILABILITY[o.availability] || '—'}</p>
          {o.latitude && o.longitude && <a className="btn btn-outline" href={`https://www.google.com/maps?q=${o.latitude},${o.longitude}`} target="_blank" rel="noreferrer"><MapPin size={16} aria-hidden="true" /> Ouvrir la position GPS</a>}
        </Card>
        <Card className="mt"><h3>Colis</h3>{o.items.map((i, k) => <div key={k}>{i.name} × {i.quantity}</div>)}<p className="mt"><strong>À encaisser : {money(o.amount_due)}</strong></p></Card>

        {d.status === 'assigned' && <Button className="btn-lg btn-block mt" loading={busy === 's'} onClick={() => call('s', 'start')}>Démarrer la livraison</Button>}
        {d.status === 'assigned' && <p className="muted sm">Un code de livraison sera envoyé au client.</p>}
        {d.status === 'out_for_delivery' && (
          <Card className="mt"><h3>Confirmer la livraison</h3><p className="muted sm">Demandez au client le code à 4 chiffres reçu par message.</p>
            <div className="otp"><input aria-label="Code de livraison" inputMode="numeric" maxLength={4} autoComplete="one-time-code" value={otp} onChange={(e) => setOtp(e.target.value.replace(/\D/g, ''))} style={{ width: 180, letterSpacing: '.6em' }} /></div>
            <Textarea id="cm" label="Commentaire (facultatif)" value={comment} onChange={(e) => setComment(e.target.value)} />
            <Button variant="success" className="btn-lg btn-block" disabled={otp.length !== 4} loading={busy === 'd'} onClick={() => call('d', 'deliver', { otp, comment, photo_consent: consent })}>Valider la livraison</Button></Card>)}
        {open && (
          <Card className="mt"><h3>Un problème ?</h3>
            {!failing ? <Button variant="danger" className="btn-block" onClick={() => setFailing(true)}>Déclarer un échec</Button> : (<>
              <Textarea id="fc" label="Commentaire (facultatif)" value={comment} onChange={(e) => setComment(e.target.value)} />
              <div className="stack">{Object.entries(FAILURE).map(([k, l]) => <Button key={k} variant="danger" loading={busy === k} onClick={() => call(k, 'fail', { reason: k, comment })}>{l}</Button>)}<Button variant="ghost" onClick={() => setFailing(false)}>Annuler</Button></div></>)}</Card>)}
        {!open && <Notice tone="blue">Cette livraison est clôturée.</Notice>}
      </>); }}</Async>
  );
}
