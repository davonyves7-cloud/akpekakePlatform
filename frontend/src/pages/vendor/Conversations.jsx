import { useEffect, useRef, useState } from 'react';
import api, { errMsg } from '../../api';
import useFetch from '../../useFetch';
import { Async, Badge, Button, Empty, Notice, PageHeader, StatusBadge, Card, Textarea } from '../../components/ui';
import { CONFIRMATION, MSG_STATUS } from '../../labels';
import { dateTime } from '../../format';

function Thread({ id, onBack }) {
  const q = useFetch(`/conversations/${id}`);
  const [body, setBody] = useState('');
  const [msg, setMsg] = useState(null);
  const [busy, setBusy] = useState(false);
  const end = useRef(null);
  useEffect(() => { end.current?.scrollIntoView?.({ block: 'end' }); }, [q.data]);
  const send = async (e) => {
    e.preventDefault(); if (!body.trim()) return; setBusy(true); setMsg(null);
    try { await api.post(`/conversations/${id}/messages`, { body }); setBody(''); q.reload(); } catch (x) { setMsg(errMsg(x)); } finally { setBusy(false); }
  };
  const takeOver = async () => { try { await api.post(`/conversations/${id}/take-over`); q.reload(); setMsg('Automatisation arrêtée pour cette conversation.'); } catch (x) { setMsg(errMsg(x)); } };
  return (
    <Async q={q}>{(d) => (
      <Card>
        <div className="row between"><div><Button variant="ghost" onClick={onBack} className="back">← Retour</Button><strong>{d.conversation.customer?.name || d.conversation.contact_phone}</strong>
          {d.conversation.order && <span className="muted sm"> · {d.conversation.order.reference} <StatusBadge map={CONFIRMATION} value={d.conversation.order.confirmation_status} /></span>}</div>
          {d.session?.status === 'active' && <Button variant="outline" onClick={takeOver}>Prendre la main</Button>}</div>
        {d.session && <p className="muted sm">Scénario : {{ active: 'actif', completed: 'terminé', cancelled: 'annulé', expired: 'expiré', manual: 'repris par le vendeur' }[d.session.status]} · relances envoyées : {d.session.reminders_sent}</p>}
        {msg && <Notice tone="blue">{msg}</Notice>}
        <div className="stack" style={{ maxHeight: '50vh', overflowY: 'auto', padding: '.5rem 0' }}>
          {d.messages.length === 0 && <Empty title="Aucun message" />}
          {d.messages.map((m) => (
            <div key={m.id} className={`bubble ${m.direction}`}>{m.body}
              <div className="meta">{dateTime(m.created_at)} · {MSG_STATUS[m.status] || m.status}{m.simulated && ' (aucun envoi réel)'}{m.error && <span style={{ color: 'var(--red)' }}> · {m.error}</span>}</div></div>))}
          <div ref={end} />
        </div>
        <form onSubmit={send}><Textarea id="mb" label="Message au client (arrête l’automatisation)" value={body} onChange={(e) => setBody(e.target.value)} maxLength={1000} />
          <Button type="submit" loading={busy}>Envoyer</Button></form>
      </Card>)}</Async>
  );
}

export default function Conversations() {
  const q = useFetch('/conversations');
  const [sel, setSel] = useState(null);
  return (
    <>
      <PageHeader title="Conversations" subtitle="Historique horodaté des messages échangés avec vos clients" />
      <div className="grid g2 stack-m" style={{ gridTemplateColumns: undefined }}>
        <div style={{ display: sel && window.innerWidth < 768 ? 'none' : 'block' }}>
          <Async q={q} isEmpty={(d) => d.data.length === 0} empty={<Empty title="Aucune conversation" text="Elles apparaissent dès qu’une confirmation est lancée." />}>{(d) => (
            <div className="stack">{d.data.map((c) => (
              <button key={c.id} onClick={() => setSel(c.id)} className="card" style={{ textAlign: 'left', cursor: 'pointer', borderColor: sel === c.id ? 'var(--navy)' : undefined }}>
                <div className="row between"><strong>{c.customer?.name || c.contact_phone}</strong>{c.order && <Badge tone="blue">{c.order.reference}</Badge>}</div>
                <span className="muted sm">{c.messages_count} message(s) · {dateTime(c.last_message_at)}</span></button>))}</div>)}</Async>
        </div>
        <div>{sel ? <Thread id={sel} onBack={() => setSel(null)} /> : <Card><p className="muted">Sélectionnez une conversation.</p></Card>}</div>
      </div>
    </>
  );
}
